<?php

namespace Pterodactyl\Tests\Integration\Services\Plutonium;

use Mockery\MockInterface;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\PlutoniumKey;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Exceptions\DisplayException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Pterodactyl\Tests\Integration\IntegrationTestCase;
use Pterodactyl\Repositories\Wings\DaemonPowerRepository;
use Pterodactyl\Services\Plutonium\PlutoniumKeyService;

class PlutoniumKeyServiceTest extends IntegrationTestCase
{
    use DatabaseTransactions;

    private PlutoniumKeyService $service;

    private MockInterface $daemonPower;

    private Egg $egg;

    private EggVariable $keyVar;

    private EggVariable $modeVar;

    public function setUp(): void
    {
        parent::setUp();

        $this->daemonPower = \Mockery::mock(DaemonPowerRepository::class);
        $this->daemonPower->allows('setServer')->andReturnSelf();
        $this->app->instance(DaemonPowerRepository::class, $this->daemonPower);

        $this->service = $this->app->make(PlutoniumKeyService::class);

        $this->egg = Egg::query()->firstOrFail();
        $this->keyVar = EggVariable::query()->updateOrCreate(
            ['egg_id' => $this->egg->id, 'env_variable' => 'PLUTONIUM_KEY'],
            [
                'name' => 'Plutonium Server Key',
                'description' => 'test',
                'default_value' => '',
                'user_viewable' => false,
                'user_editable' => false,
                'rules' => 'nullable|string|max:128',
            ]
        );
        $this->modeVar = EggVariable::query()->updateOrCreate(
            ['egg_id' => $this->egg->id, 'env_variable' => 'PLUTONIUM_MODE'],
            [
                'name' => 'Plutonium Mode',
                'description' => 'test',
                'default_value' => 't6mp',
                'user_viewable' => true,
                'user_editable' => true,
                'rules' => 'required|string',
            ]
        );
    }

    public function testImportSkipsDuplicates(): void
    {
        $first = $this->service->import('t6zm', "key-aaa\nkey-bbb\n");
        $second = $this->service->import('t6zm', "key-aaa\nkey-ccc\n");

        $this->assertSame(2, $first['imported']);
        $this->assertSame(0, $first['skipped']);
        $this->assertSame(1, $second['imported']);
        $this->assertSame(1, $second['skipped']);
        $this->assertSame(3, PlutoniumKey::query()->where('mode', 't6zm')->count());
    }

    public function testAssignOnCreateUsesAvailableKey(): void
    {
        $this->service->import('t6mp', "client-key-1\n");
        $server = $this->serverWithMode('t6mp');

        $demo = $this->service->assignOnCreate($server, ['PLUTONIUM_MODE' => 't6mp']);

        $this->assertNull($demo);
        $this->assertSame('client-key-1', $this->readKey($server));
        $this->assertSame(PlutoniumKey::STATUS_ASSIGNED, PlutoniumKey::query()->first()->status);
        $this->assertFalse(PlutoniumKey::query()->first()->is_demo);
        $this->assertSame($server->id, PlutoniumKey::query()->first()->server_id);
    }

    public function testAssignOnCreateRespectsProvidedKey(): void
    {
        $this->service->import('t6mp', "pool-key\n");
        $server = $this->serverWithMode('t6mp');

        $demo = $this->service->assignOnCreate($server, [
            'PLUTONIUM_MODE' => 't6mp',
            'PLUTONIUM_KEY' => 'manual-key',
        ]);

        $this->assertNull($demo);
        $this->assertSame('available', PlutoniumKey::query()->first()->status);
        $this->assertSame('', $this->readKey($server));
    }

    public function testLinkToDemoAndReclaimStopsDemo(): void
    {
        $this->service->import('t6zm', "shared-key\n");
        /** @var PlutoniumKey $key */
        $key = PlutoniumKey::query()->firstOrFail();

        $demoServer = $this->serverWithMode('t6zm');
        $this->service->linkToDemo($key, $demoServer);
        $key->refresh();

        $this->assertTrue($key->is_demo);
        $this->assertSame('shared-key', $this->readKey($demoServer));

        $customer = $this->serverWithMode('t6zm');
        $this->daemonPower->shouldReceive('send')->once()->with('stop');

        $reclaimedFrom = $this->service->assignOnCreate($customer, ['PLUTONIUM_MODE' => 't6zm']);
        $this->assertNotNull($reclaimedFrom);
        $this->assertSame($demoServer->id, $reclaimedFrom->id);

        $this->service->stopDemo($reclaimedFrom);

        $this->assertSame('', $this->readKey($demoServer));
        $this->assertSame('shared-key', $this->readKey($customer));
        $key->refresh();
        $this->assertFalse($key->is_demo);
        $this->assertSame($customer->id, $key->server_id);
    }

    public function testAssignFailsWhenPoolEmpty(): void
    {
        $server = $this->serverWithMode('iw5mp');

        $this->expectException(DisplayException::class);
        $this->service->assignOnCreate($server, ['PLUTONIUM_MODE' => 'iw5mp']);
    }

    public function testReleaseForServerReturnsKeyToPool(): void
    {
        $this->service->import('t5mp', "t5-key\n");
        $server = $this->serverWithMode('t5mp');
        $this->service->assignOnCreate($server, ['PLUTONIUM_MODE' => 't5mp']);

        $this->service->releaseForServer($server);

        $key = PlutoniumKey::query()->firstOrFail();
        $this->assertSame(PlutoniumKey::STATUS_AVAILABLE, $key->status);
        $this->assertNull($key->server_id);
    }

    private function serverWithMode(string $mode): Server
    {
        $server = $this->createServerModel(['egg_id' => $this->egg->id, 'nest_id' => $this->egg->nest_id]);
        ServerVariable::query()->updateOrCreate(
            ['server_id' => $server->id, 'variable_id' => $this->modeVar->id],
            ['variable_value' => $mode],
        );
        ServerVariable::query()->updateOrCreate(
            ['server_id' => $server->id, 'variable_id' => $this->keyVar->id],
            ['variable_value' => ''],
        );

        return $server;
    }

    private function readKey(Server $server): string
    {
        return (string) ServerVariable::query()
            ->where('server_id', $server->id)
            ->where('variable_id', $this->keyVar->id)
            ->value('variable_value');
    }
}
