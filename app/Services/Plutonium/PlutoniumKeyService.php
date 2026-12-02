<?php

namespace Pterodactyl\Services\Plutonium;

use Illuminate\Support\Facades\Log;
use Illuminate\Database\ConnectionInterface;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\PlutoniumKey;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Exceptions\Http\Connection\DaemonConnectionException;
use Pterodactyl\Repositories\Wings\DaemonPowerRepository;

class PlutoniumKeyService
{
    public function __construct(
        private ConnectionInterface $connection,
        private DaemonPowerRepository $daemonPower,
    ) {
    }

    /**
     * @return list<string>
     */
    public function modes(): array
    {
        return array_keys(config('plutonium.modes', []));
    }

    public function modeLabel(string $mode): string
    {
        return (string) (config('plutonium.modes')[$mode] ?? $mode);
    }

    /**
     * Import one key per line for a given mode. Duplicates (by hash) are skipped.
     *
     * @return array{imported: int, skipped: int}
     */
    public function import(string $mode, string $raw, ?string $note = null): array
    {
        $this->assertMode($mode);

        $lines = preg_split('/\R+/', $raw) ?: [];
        $imported = 0;
        $skipped = 0;

        foreach ($lines as $line) {
            $key = trim($line);
            if ($key === '' || str_starts_with($key, '#')) {
                continue;
            }
            if (strlen($key) > 128) {
                throw new DisplayException('Uma das keys excede 128 caracteres.');
            }

            $hash = PlutoniumKey::hashFor($key);
            if (PlutoniumKey::query()->where('key_hash', $hash)->exists()) {
                ++$skipped;
                continue;
            }

            PlutoniumKey::query()->create([
                'mode' => $mode,
                'key_value' => $key,
                'key_hash' => $hash,
                'status' => PlutoniumKey::STATUS_AVAILABLE,
                'is_demo' => false,
                'note' => $note,
            ]);
            ++$imported;
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * Called during server creation. If the egg uses a Plutonium key variable and
     * no value was provided, claim a free (or reclaimable demo) key for PLUTONIUM_MODE.
     *
     * Returns the demo server that must be stopped after the DB transaction, if any.
     */
    public function assignOnCreate(Server $server, array $environment = []): ?Server
    {
        if (!$this->eggHasKeyVariable($server)) {
            return null;
        }

        $provided = $this->providedKeyFromEnvironment($environment);
        if ($provided === '') {
            $provided = trim((string) ($this->readServerKey($server) ?? ''));
        }
        if ($provided !== '') {
            return null;
        }

        $mode = trim((string) ($environment[$this->envMode()] ?? $this->readServerMode($server) ?? ''));
        if ($mode === '') {
            throw new DisplayException('Servidor Plutonium sem PLUTONIUM_MODE; não é possível atribuir uma key.');
        }
        $this->assertMode($mode);

        return $this->connection->transaction(function () use ($server, $mode) {
            [$key, $demo] = $this->claimForMode($mode);
            $this->attach($key, $server, isDemo: false);

            return $demo;
        });
    }

    /**
     * Admin: link an available key to a demo server and fill the key env var.
     */
    public function linkToDemo(PlutoniumKey $key, Server $server): void
    {
        if (!$key->isAvailable()) {
            throw new DisplayException('Só é possível vincular keys disponíveis a demos.');
        }
        if (!$this->eggHasKeyVariable($server)) {
            throw new DisplayException('O servidor escolhido não é um egg Plutonium (sem variável de key).');
        }

        $mode = $this->readServerMode($server);
        if ($mode === null || $mode === '') {
            throw new DisplayException('O servidor demo não tem PLUTONIUM_MODE definido.');
        }
        if ($mode !== $key->mode) {
            throw new DisplayException("A key é {$key->mode}, mas o servidor está em {$mode}.");
        }

        $existing = PlutoniumKey::query()->where('server_id', $server->id)->first();
        if ($existing) {
            throw new DisplayException('Este servidor já tem uma key Plutonium vinculada.');
        }

        $this->connection->transaction(function () use ($key, $server) {
            /** @var PlutoniumKey $locked */
            $locked = PlutoniumKey::query()->whereKey($key->id)->lockForUpdate()->firstOrFail();
            if (!$locked->isAvailable()) {
                throw new DisplayException('A key deixou de estar disponível.');
            }
            $this->attach($locked, $server, isDemo: true);
        });
    }

    /**
     * Bind a pool key to a server that already has that key in its env (import/sync).
     * Does not rewrite the env value unless it is empty.
     */
    public function bindExisting(PlutoniumKey $key, Server $server, bool $isDemo): void
    {
        if (!$this->eggHasKeyVariable($server)) {
            throw new DisplayException('O servidor escolhido não é um egg Plutonium.');
        }

        $this->connection->transaction(function () use ($key, $server, $isDemo) {
            /** @var PlutoniumKey $locked */
            $locked = PlutoniumKey::query()->whereKey($key->id)->lockForUpdate()->firstOrFail();

            $other = PlutoniumKey::query()
                ->where('server_id', $server->id)
                ->where('id', '!=', $locked->id)
                ->first();
            if ($other) {
                throw new DisplayException("Servidor #{$server->id} já está vinculado à key #{$other->id}.");
            }

            if ($locked->server_id && (int) $locked->server_id !== (int) $server->id) {
                throw new DisplayException("A key #{$locked->id} já está vinculada ao servidor #{$locked->server_id}.");
            }

            $current = trim((string) ($this->readServerKey($server) ?? ''));
            $locked->forceFill([
                'status' => PlutoniumKey::STATUS_ASSIGNED,
                'is_demo' => $isDemo,
                'server_id' => $server->id,
                'assigned_at' => $locked->assigned_at ?? now(),
            ])->save();

            if ($current === '') {
                $this->writeServerKey($server, (string) $locked->key_value);
            }
        });
    }

    /**
     * Detach a key from its server, clear the env var, and return it to the pool.
     */
    public function release(PlutoniumKey $key, bool $clearServerVariable = true): void
    {
        $this->connection->transaction(function () use ($key, $clearServerVariable) {
            /** @var PlutoniumKey $locked */
            $locked = PlutoniumKey::query()->whereKey($key->id)->lockForUpdate()->firstOrFail();
            $server = $locked->server_id ? Server::query()->find($locked->server_id) : null;

            if ($clearServerVariable && $server) {
                $this->writeServerKey($server, '');
            }

            $locked->forceFill([
                'status' => PlutoniumKey::STATUS_AVAILABLE,
                'is_demo' => false,
                'server_id' => null,
                'assigned_at' => null,
            ])->save();
        });
    }

    public function disable(PlutoniumKey $key): void
    {
        if ($key->server_id) {
            $this->release($key);
        }

        $key->forceFill([
            'status' => PlutoniumKey::STATUS_DISABLED,
            'is_demo' => false,
            'server_id' => null,
            'assigned_at' => null,
        ])->save();
    }

    public function enable(PlutoniumKey $key): void
    {
        if ($key->status !== PlutoniumKey::STATUS_DISABLED) {
            return;
        }

        $key->forceFill([
            'status' => PlutoniumKey::STATUS_AVAILABLE,
            'is_demo' => false,
            'server_id' => null,
            'assigned_at' => null,
        ])->save();
    }

    /**
     * Release the key bound to a server (called on server deletion).
     */
    public function releaseForServer(Server $server): void
    {
        $key = PlutoniumKey::query()->where('server_id', $server->id)->first();
        if (!$key) {
            return;
        }

        // Server row is about to go away; no need to clear the env var.
        $this->release($key, clearServerVariable: false);
    }

    /**
     * Stop a demo after its key was reclaimed. Failures are logged, not thrown.
     */
    public function stopDemo(Server $demo): void
    {
        if ($demo->isSuspended()) {
            return;
        }

        try {
            $this->daemonPower->setServer($demo)->send('stop');
        } catch (DaemonConnectionException $exception) {
            Log::warning('Falha ao parar demo Plutonium após reclaim da key.', [
                'server_uuid' => $demo->uuid,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @return array{0: PlutoniumKey, 1: Server|null}
     */
    private function claimForMode(string $mode): array
    {
        /** @var PlutoniumKey|null $available */
        $available = PlutoniumKey::query()
            ->where('mode', $mode)
            ->where('status', PlutoniumKey::STATUS_AVAILABLE)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($available) {
            return [$available, null];
        }

        /** @var PlutoniumKey|null $demoKey */
        $demoKey = PlutoniumKey::query()
            ->where('mode', $mode)
            ->where('status', PlutoniumKey::STATUS_ASSIGNED)
            ->where('is_demo', true)
            ->orderBy('assigned_at')
            ->lockForUpdate()
            ->first();

        if (!$demoKey || !$demoKey->server_id) {
            throw new DisplayException("Sem keys Plutonium disponíveis para o modo {$mode}.");
        }

        $demo = Server::query()->find($demoKey->server_id);
        if ($demo) {
            $this->writeServerKey($demo, '');
        }

        $demoKey->forceFill([
            'status' => PlutoniumKey::STATUS_AVAILABLE,
            'is_demo' => false,
            'server_id' => null,
            'assigned_at' => null,
        ])->save();

        return [$demoKey->fresh(), $demo];
    }

    private function attach(PlutoniumKey $key, Server $server, bool $isDemo): void
    {
        $key->forceFill([
            'status' => PlutoniumKey::STATUS_ASSIGNED,
            'is_demo' => $isDemo,
            'server_id' => $server->id,
            'assigned_at' => now(),
        ])->save();

        $this->writeServerKey($server, (string) $key->key_value);
    }

    private function eggHasKeyVariable(Server $server): bool
    {
        return $this->resolveKeyVariable($server) !== null;
    }

    private function writeServerKey(Server $server, string $value): void
    {
        $variable = $this->resolveKeyVariable($server);
        if (!$variable) {
            return;
        }

        ServerVariable::query()->updateOrCreate(
            ['server_id' => $server->id, 'variable_id' => $variable->id],
            ['variable_value' => $value],
        );
    }

    private function readServerKey(Server $server): ?string
    {
        $variable = $this->resolveKeyVariable($server);
        if (!$variable) {
            return null;
        }

        $row = ServerVariable::query()
            ->where('server_id', $server->id)
            ->where('variable_id', $variable->id)
            ->first();

        return $row?->variable_value;
    }

    private function readServerMode(Server $server): ?string
    {
        return $this->readEnv($server, $this->envMode());
    }

    private function readEnv(Server $server, string $env): ?string
    {
        /** @var EggVariable|null $variable */
        $variable = EggVariable::query()
            ->where('egg_id', $server->egg_id)
            ->where('env_variable', $env)
            ->first();

        if (!$variable) {
            return null;
        }

        $row = ServerVariable::query()
            ->where('server_id', $server->id)
            ->where('variable_id', $variable->id)
            ->first();

        return $row?->variable_value;
    }

    private function resolveKeyVariable(Server $server): ?EggVariable
    {
        $server->loadMissing('egg');

        foreach ($this->envKeyCandidates() as $name) {
            /** @var EggVariable|null $variable */
            $variable = EggVariable::query()
                ->where('egg_id', $server->egg_id)
                ->where('env_variable', $name)
                ->first();
            if ($variable) {
                return $variable;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function envKeyCandidates(): array
    {
        $names = array_merge(
            [(string) config('plutonium.env_key', 'PLUTONIUM_SERVER_KEY')],
            (array) config('plutonium.env_key_aliases', ['PLUTONIUM_SERVER_KEY', 'PLUTONIUM_KEY']),
        );

        return array_values(array_unique(array_filter($names)));
    }

    private function providedKeyFromEnvironment(array $environment): string
    {
        foreach ($this->envKeyCandidates() as $name) {
            $value = trim((string) ($environment[$name] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function assertMode(string $mode): void
    {
        if (!in_array($mode, $this->modes(), true)) {
            throw new DisplayException("Mode Plutonium inválido: {$mode}.");
        }
    }

    private function envMode(): string
    {
        return (string) config('plutonium.env_mode', 'PLUTONIUM_MODE');
    }
}
