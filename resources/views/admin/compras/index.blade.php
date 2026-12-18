@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp
    <div class="d-flex justify-content-between align-items-center"><h1>Compras a proveedores</h1><a href="{{ route('admin.compras.create') }}" class="btn btn-primary">Registrar compra</a></div>
    <hr>
    <div class="card"><div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4"><select name="proveedor" class="form-select"><option value="">Todos los proveedores</option>@foreach ($proveedores as $p)<option value="{{ $p->id }}" @selected((string) request('proveedor') === (string) $p->id)>{{ $p->nombre }}</option>@endforeach</select></div>
            <div class="col-md-3"><input type="date" name="desde" value="{{ request('desde') }}" class="form-control"></div>
            <div class="col-md-3"><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control"></div>
            <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filtrar</button></div>
        </form>
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>#</th><th>Fecha</th><th>Proveedor</th><th>Referencia</th><th>Cuenta</th><th class="text-center">Líneas</th><th class="text-end">Total</th></tr></thead>
            <tbody>
                @forelse ($compras as $c)
                    <tr>
                        <td><a href="{{ route('admin.compras.show', $c->id) }}">#{{ $c->id }}</a></td>
                        <td>{{ $c->fecha->format('d/m/Y') }}</td><td>{{ $c->proveedor->nombre }}</td><td>{{ $c->referencia }}</td>
                        <td>{{ $c->cuenta->nombre }}</td><td class="text-center">{{ $c->detalles_count }}</td>
                        <td class="text-end">{{ $d }} {{ number_format($c->total, 2) }}</td>
                    </tr>
                @empty <tr><td colspan="7" class="text-center text-muted">No hay compras registradas.</td></tr> @endforelse
            </tbody>
        </table></div>
        {{ $compras->links('pagination::bootstrap-4') }}
    </div></div>
@endsection
