@extends('layouts.admin')

@section('content')
    <h1>Bitácora de actividad</h1>
    <p class="text-muted">Registro de lo que hace cada usuario del panel (crear, editar, eliminar, confirmar pagos, ajustar stock...).</p>
    <hr>
    <div class="card"><div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3"><select name="usuario" class="form-select"><option value="">Todos los usuarios</option>@foreach ($usuarios as $u)<option value="{{ $u->id }}" @selected((string) request('usuario') === (string) $u->id)>{{ $u->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="modulo" class="form-select"><option value="">Todos los módulos</option>@foreach ($modulos as $m)<option value="{{ $m }}" @selected(request('modulo') === $m)>{{ ucfirst($m) }}</option>@endforeach</select></div>
            <div class="col-md-2"><input type="date" name="desde" value="{{ request('desde') }}" class="form-control"></div>
            <div class="col-md-2"><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control"></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Filtrar</button></div>
        </form>
        <div class="table-responsive"><table class="table table-sm align-middle">
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Módulo</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead>
            <tbody>
                @forelse ($registros as $r)
                    <tr>
                        <td>{{ $r->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ optional($r->usuario)->name ?? '—' }}</td>
                        <td><span class="badge bg-secondary">{{ ucfirst($r->modulo) }}</span></td>
                        <td>{{ $r->accion }}</td>
                        <td class="small">{{ $r->descripcion }}</td>
                        <td class="small text-muted">{{ $r->ip }}</td>
                    </tr>
                @empty <tr><td colspan="6" class="text-center text-muted">Sin registros.</td></tr> @endforelse
            </tbody>
        </table></div>
        {{ $registros->links('pagination::bootstrap-4') }}
    </div></div>
@endsection
