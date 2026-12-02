<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Validation\Rule;
use Pterodactyl\Models\PlutoniumKey;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Plutonium\PlutoniumKeyService;

class PlutoniumKeysController extends Controller
{
    public function __construct(
        private AlertsMessageBag $alert,
        private PlutoniumKeyService $keys,
    ) {
    }

    public function index(Request $request): View
    {
        $mode = $request->query('mode');
        $status = $request->query('status');

        $query = PlutoniumKey::query()->with(['server.user'])->orderByDesc('id');
        if (is_string($mode) && $mode !== '') {
            $query->where('mode', $mode);
        }
        if (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }

        $counts = PlutoniumKey::query()
            ->selectRaw('mode, status, is_demo, COUNT(*) as total')
            ->groupBy('mode', 'status', 'is_demo')
            ->get();

        $byMode = [];
        foreach (array_keys(config('plutonium.modes', [])) as $m) {
            $byMode[$m] = ['available' => 0, 'assigned' => 0, 'demo' => 0, 'disabled' => 0];
        }
        foreach ($counts as $row) {
            if (!isset($byMode[$row->mode])) {
                $byMode[$row->mode] = ['available' => 0, 'assigned' => 0, 'demo' => 0, 'disabled' => 0];
            }
            if ($row->status === PlutoniumKey::STATUS_AVAILABLE) {
                $byMode[$row->mode]['available'] += (int) $row->total;
            } elseif ($row->status === PlutoniumKey::STATUS_DISABLED) {
                $byMode[$row->mode]['disabled'] += (int) $row->total;
            } elseif ($row->is_demo) {
                $byMode[$row->mode]['demo'] += (int) $row->total;
            } else {
                $byMode[$row->mode]['assigned'] += (int) $row->total;
            }
        }

        return view('admin.plutonium.keys', [
            'keys' => $query->paginate(50)->appends($request->query()),
            'byMode' => $byMode,
            'modes' => config('plutonium.modes', []),
            'filterMode' => $mode,
            'filterStatus' => $status,
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'string', Rule::in(array_keys(config('plutonium.modes', [])))],
            'keys' => 'required|string',
            'note' => 'nullable|string|max:191',
        ]);

        $result = $this->keys->import($data['mode'], $data['keys'], $data['note'] ?? null);
        $this->alert->success("Importadas {$result['imported']} key(s); {$result['skipped']} duplicada(s) ignorada(s).")->flash();

        return redirect()->route('admin.plutonium.keys', ['mode' => $data['mode']]);
    }

    public function linkDemo(Request $request, PlutoniumKey $key): RedirectResponse
    {
        $data = $request->validate([
            'server_id' => 'required|integer|exists:servers,id',
        ]);

        $server = Server::query()->findOrFail($data['server_id']);
        $this->keys->linkToDemo($key, $server);
        $this->alert->success("Key vinculada ao demo \"{$server->name}\" e PLUTONIUM_KEY preenchida.")->flash();

        return redirect()->route('admin.plutonium.keys', ['mode' => $key->mode]);
    }

    public function release(PlutoniumKey $key): RedirectResponse
    {
        $this->keys->release($key);
        $this->alert->success('Key libertada e devolvida ao stock.')->flash();

        return redirect()->route('admin.plutonium.keys', ['mode' => $key->mode]);
    }

    public function disable(PlutoniumKey $key): RedirectResponse
    {
        $this->keys->disable($key);
        $this->alert->success('Key desativada.')->flash();

        return redirect()->route('admin.plutonium.keys', ['mode' => $key->mode]);
    }

    public function enable(PlutoniumKey $key): RedirectResponse
    {
        $this->keys->enable($key);
        $this->alert->success('Key reativada (disponível).')->flash();

        return redirect()->route('admin.plutonium.keys', ['mode' => $key->mode]);
    }

    public function destroy(PlutoniumKey $key): RedirectResponse
    {
        if ($key->status === PlutoniumKey::STATUS_ASSIGNED) {
            $this->alert->danger('Liberta a key do servidor antes de apagar.')->flash();

            return redirect()->route('admin.plutonium.keys', ['mode' => $key->mode]);
        }

        $mode = $key->mode;
        $key->delete();
        $this->alert->success('Key removida do stock.')->flash();

        return redirect()->route('admin.plutonium.keys', ['mode' => $mode]);
    }
}
