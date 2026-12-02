@extends('layouts.admin')

@section('title')
    Plutonium Keys
@endsection

@section('content-header')
    <h1>Plutonium Keys<small>Stock de server keys por mode (t6mp, t6zm, …).</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Plutonium Keys</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Stock por mode</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Mode</th>
                            <th>Disponíveis</th>
                            <th>Clientes</th>
                            <th>Demos (reclaimáveis)</th>
                            <th>Desativadas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($modes as $mode => $label)
                            @php $c = $byMode[$mode] ?? ['available' => 0, 'assigned' => 0, 'demo' => 0, 'disabled' => 0]; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.plutonium.keys', ['mode' => $mode]) }}">{{ $label }}</a>
                                    <code class="text-muted">{{ $mode }}</code>
                                </td>
                                <td><span class="label label-success">{{ $c['available'] }}</span></td>
                                <td><span class="label label-primary">{{ $c['assigned'] }}</span></td>
                                <td><span class="label label-warning">{{ $c['demo'] }}</span></td>
                                <td><span class="label label-default">{{ $c['disabled'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="box box-success">
            <div class="box-header with-border">
                <h3 class="box-title">Importar keys</h3>
            </div>
            <form action="{{ route('admin.plutonium.keys.import') }}" method="POST">
                <div class="box-body">
                    {!! csrf_field() !!}
                    <div class="form-group">
                        <label for="pMode" class="control-label">Mode</label>
                        <select name="mode" id="pMode" class="form-control" required>
                            @foreach($modes as $mode => $label)
                                <option value="{{ $mode }}" @selected(old('mode', $filterMode) === $mode)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="pKeys" class="control-label">Keys (uma por linha)</label>
                        <textarea name="keys" id="pKeys" class="form-control" rows="10" required placeholder="abcd1234...&#10;efgh5678...">{{ old('keys') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label for="pNote" class="control-label">Nota (opcional)</label>
                        <input type="text" name="note" id="pNote" class="form-control" value="{{ old('note') }}" maxlength="191" placeholder="lote março 2026" />
                    </div>
                    <p class="text-muted small">
                        Na criação de um servidor cliente (WHMCS/API), o painel pega automaticamente uma key
                        <strong>disponível</strong> do <code>PLUTONIUM_MODE</code>. Se não houver, reclaima de um
                        <strong>demo</strong> (limpa o env e para o demo).
                    </p>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-success pull-right">Importar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Keys</h3>
                <div class="box-tools">
                    <form method="GET" action="{{ route('admin.plutonium.keys') }}" class="form-inline" style="display:inline-block">
                        <select name="mode" class="form-control input-sm" onchange="this.form.submit()">
                            <option value="">Todos os modes</option>
                            @foreach($modes as $mode => $label)
                                <option value="{{ $mode }}" @selected($filterMode === $mode)>{{ $mode }}</option>
                            @endforeach
                        </select>
                        <select name="status" class="form-control input-sm" onchange="this.form.submit()">
                            <option value="">Todos os estados</option>
                            <option value="available" @selected($filterStatus === 'available')>available</option>
                            <option value="assigned" @selected($filterStatus === 'assigned')>assigned</option>
                            <option value="disabled" @selected($filterStatus === 'disabled')>disabled</option>
                        </select>
                    </form>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Key</th>
                            <th>Mode</th>
                            <th>Estado</th>
                            <th>Servidor</th>
                            <th>Nota</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($keys as $key)
                            <tr>
                                <td><code title="ID {{ $key->id }}">{{ $key->masked() }}</code></td>
                                <td><code>{{ $key->mode }}</code></td>
                                <td>
                                    @if($key->status === 'available')
                                        <span class="label label-success">available</span>
                                    @elseif($key->status === 'disabled')
                                        <span class="label label-default">disabled</span>
                                    @elseif($key->is_demo)
                                        <span class="label label-warning">demo</span>
                                    @else
                                        <span class="label label-primary">cliente</span>
                                    @endif
                                </td>
                                <td>
                                    @if($key->server)
                                        <a href="{{ route('admin.servers.view', $key->server_id) }}">
                                            {{ $key->server->name }}
                                        </a>
                                        <div class="text-muted small">#{{ $key->server_id }} · {{ $key->server->uuidShort }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $key->note }}</td>
                                <td class="text-right" style="white-space:nowrap">
                                    @if($key->status === 'available')
                                        <button type="button" class="btn btn-xs btn-warning" data-toggle="modal" data-target="#linkDemo{{ $key->id }}">Vincular demo</button>
                                        <form action="{{ route('admin.plutonium.keys.disable', $key->id) }}" method="POST" style="display:inline">
                                            {!! csrf_field() !!}
                                            <button type="submit" class="btn btn-xs btn-default">Desativar</button>
                                        </form>
                                        <form action="{{ route('admin.plutonium.keys.delete', $key->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Apagar esta key do stock?')">
                                            {!! csrf_field() !!}
                                            <input type="hidden" name="_method" value="DELETE" />
                                            <button type="submit" class="btn btn-xs btn-danger">Apagar</button>
                                        </form>
                                    @elseif($key->status === 'assigned')
                                        <form action="{{ route('admin.plutonium.keys.release', $key->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Libertar esta key? O PLUTONIUM_KEY do servidor será limpo.')">
                                            {!! csrf_field() !!}
                                            <button type="submit" class="btn btn-xs btn-primary">Libertar</button>
                                        </form>
                                        <form action="{{ route('admin.plutonium.keys.disable', $key->id) }}" method="POST" style="display:inline">
                                            {!! csrf_field() !!}
                                            <button type="submit" class="btn btn-xs btn-default">Desativar</button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.plutonium.keys.enable', $key->id) }}" method="POST" style="display:inline">
                                            {!! csrf_field() !!}
                                            <button type="submit" class="btn btn-xs btn-success">Reativar</button>
                                        </form>
                                        <form action="{{ route('admin.plutonium.keys.delete', $key->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Apagar esta key do stock?')">
                                            {!! csrf_field() !!}
                                            <input type="hidden" name="_method" value="DELETE" />
                                            <button type="submit" class="btn btn-xs btn-danger">Apagar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>

                            @if($key->status === 'available')
                                <div class="modal fade" id="linkDemo{{ $key->id }}" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <form action="{{ route('admin.plutonium.keys.link', $key->id) }}" method="POST">
                                                {!! csrf_field() !!}
                                                <div class="modal-header">
                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                    <h4 class="modal-title">Vincular key a demo ({{ $key->mode }})</h4>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-muted">A key será marcada como demo (reclaimável) e escrita em <code>PLUTONIUM_KEY</code> do servidor.</p>
                                                    <div class="form-group">
                                                        <label class="control-label">ID do servidor</label>
                                                        <input type="number" name="server_id" class="form-control" required min="1" placeholder="ex.: 123" />
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                                                    <button type="submit" class="btn btn-warning">Vincular</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding:24px">Nenhuma key neste filtro.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($keys->hasPages())
                <div class="box-footer">
                    {{ $keys->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
