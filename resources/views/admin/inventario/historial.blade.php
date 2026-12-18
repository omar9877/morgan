@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp
    <h1>{{ $producto->nombre }} <small class="text-muted fs-6">{{ $producto->codigo }}</small></h1>
    <p class="mb-2">Stock actual: <strong>{{ $producto->stock }}</strong> · Costo: {{ $d }} {{ number_format($producto->precio_compra, 2) }} · Precio de venta: {{ $d }} {{ (int) $producto->precio_venta }}</p>
    <a href="{{ route('admin.inventario.index') }}" class="btn btn-sm btn-outline-secondary mb-3">Volver al inventario</a>
    <hr>

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Movimientos</h5></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Fecha</th><th>Tipo</th><th class="text-end">Cant.</th><th class="text-end">Stock</th><th>Motivo / usuario</th></tr></thead>
                        <tbody>
                            @forelse ($movimientos as $m)
                                <tr>
                                    <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $m->etiqueta() }}</td>
                                    <td class="text-end">{{ $m->cantidad > 0 ? '+' : '' }}{{ $m->cantidad }}</td>
                                    <td class="text-end">{{ $m->stock_despues }}</td>
                                    <td class="small">{{ $m->motivo }} <span class="text-muted">· {{ optional($m->usuario)->name ?? 'Sistema' }}</span></td>
                                </tr>
                            @empty <tr><td colspan="5" class="text-center text-muted">Sin movimientos.</td></tr> @endforelse
                        </tbody>
                    </table>
                    {{ $movimientos->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Historial de precios</h5></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Fecha</th><th class="text-end">Compra</th><th class="text-end">Venta</th><th>Motivo</th></tr></thead>
                        <tbody>
                            @forelse ($precios as $h)
                                <tr>
                                    <td>{{ $h->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="text-end">{{ number_format($h->precio_compra, 2) }}</td>
                                    <td class="text-end">{{ number_format($h->precio_venta, 2) }}</td>
                                    <td class="small">{{ $h->motivo }} <span class="text-muted">· {{ optional($h->usuario)->name ?? 'Sistema' }}</span></td>
                                </tr>
                            @empty <tr><td colspan="4" class="text-center text-muted">Sin cambios de precio.</td></tr> @endforelse
                        </tbody>
                    </table>
                    {{ $precios->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
@endsection
