@extends('layouts.admin')

@section('content')
    <h1>Movimientos de inventario</h1>
    <hr>
    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <select name="producto" class="form-select">
                        <option value="">Todos los productos</option>
                        @foreach ($productos as $p)<option value="{{ $p->id }}" @selected((string) request('producto') === (string) $p->id)>{{ $p->nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="tipo" class="form-select">
                        <option value="">Todos los tipos</option>
                        @foreach (\App\Models\MovimientoInventario::TIPOS as $clave => $etiqueta)<option value="{{ $clave }}" @selected(request('tipo') === $clave)>{{ $etiqueta }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><input type="date" name="desde" value="{{ request('desde') }}" class="form-control"></div>
                <div class="col-md-2"><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filtrar</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="text-end">Cantidad</th><th class="text-end">Antes → Después</th><th>Motivo</th><th>Usuario</th></tr></thead>
                    <tbody>
                        @forelse ($movimientos as $m)
                            <tr>
                                <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
                                <td><a href="{{ route('admin.inventario.historial', $m->producto_id) }}">{{ optional($m->producto)->nombre }}</a></td>
                                <td><span class="badge {{ $m->cantidad > 0 ? 'bg-success' : ($m->cantidad < 0 ? 'bg-danger' : 'bg-secondary') }}">{{ $m->etiqueta() }}</span></td>
                                <td class="text-end">{{ $m->cantidad > 0 ? '+' : '' }}{{ $m->cantidad !== 0 ? $m->cantidad : $m->unidades . ' (no vuelve)' }}</td>
                                <td class="text-end">{{ $m->stock_antes }} → {{ $m->stock_despues }}</td>
                                <td class="small">{{ $m->motivo }}</td>
                                <td class="small">{{ optional($m->usuario)->name ?? 'Sistema' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Sin movimientos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $movimientos->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection
