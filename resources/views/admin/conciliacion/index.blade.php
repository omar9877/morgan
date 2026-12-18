@extends('layouts.admin')

@section('content')
    <h1>Conciliación de pagos</h1>
    <p class="text-muted">Revisa pagos pendientes, repetidos, rechazados o con diferencias, y ventas que quedaron incompletas.</p>
    <hr>

    <form method="GET" class="row g-2 mb-3 align-items-end">
        <div class="col-auto"><label class="form-label mb-0">Desde</label><input type="date" name="desde" class="form-control" value="{{ $desde }}"></div>
        <div class="col-auto"><label class="form-label mb-0">Hasta</label><input type="date" name="hasta" class="form-control" value="{{ $hasta }}"></div>
        <div class="col-auto"><button class="btn btn-primary">Aplicar</button></div>
    </form>

    @php
        $d = $ajuste->divisa;
        $monto = fn ($n) => number_format((float) $n, 2, '.', '');
        $secciones = [
            ['Pagos pendientes de verificar', 'warning', $pendientes, 'Nadie ha confirmado ni rechazado estos pagos. Aparecen aunque estén fuera del período.'],
            ['Importe declarado distinto al total', 'danger', $diferencias, 'El cliente dijo haber pagado un monto diferente al del pedido.'],
            ['Pagos rechazados o vencidos', 'secondary', $rechazados, 'Pedidos cancelados por pago no verificado.'],
            ['Ventas pagadas sin ingreso en finanzas', 'danger', $sinIngreso, 'La venta está pagada pero no tiene su ingreso: revisa Finanzas.'],
            ['Ventas pagadas sin recibo', 'warning', $sinRecibo, 'Ejecuta "php artisan tienda:procesar" para emitirlos.'],
        ];
    @endphp

    <div class="row g-3 mb-3">
        @foreach ($secciones as [$titulo, $color, $lista])
            <div class="col-6 col-lg"><div class="card h-100 border-{{ $lista->count() ? $color : 'success' }}"><div class="card-body text-center py-3">
                <h3 class="mb-0 {{ $lista->count() ? 'text-' . $color : 'text-success' }}">{{ $lista->count() }}</h3><small class="text-muted">{{ $titulo }}</small>
            </div></div></div>
        @endforeach
        <div class="col-6 col-lg"><div class="card h-100 border-{{ $repetidas->count() ? 'danger' : 'success' }}"><div class="card-body text-center py-3">
            <h3 class="mb-0 {{ $repetidas->count() ? 'text-danger' : 'text-success' }}">{{ $repetidas->count() }}</h3><small class="text-muted">Referencias repetidas</small>
        </div></div></div>
    </div>

    @foreach ($secciones as [$titulo, $color, $lista, $ayuda])
        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">{{ $titulo }} <span class="badge bg-{{ $color }}">{{ $lista->count() }}</span></h5><small class="text-muted">{{ $ayuda }}</small></div>
            @if ($lista->isNotEmpty())
                <div class="table-responsive"><table class="table table-sm table-striped mb-0">
                    <thead><tr><th>Pedido</th><th>Fecha</th><th>Cliente</th><th>Método</th><th>Referencia</th><th class="text-end">Total</th><th class="text-end">Declarado</th><th>Estado</th></tr></thead>
                    <tbody>
                        @foreach ($lista as $o)
                            <tr>
                                <td><a href="{{ route('admin.pedidos.show', $o->id) }}">#{{ $o->id }}</a></td>
                                <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $o->usuario->name }}</td>
                                <td>{{ $o->metodo_pago }}</td>
                                <td>{{ $o->transaccion_id }}</td>
                                <td class="text-end">{{ $d }} {{ $monto($o->totalBase()) }}</td>
                                <td class="text-end">{{ $o->monto_pagado !== null ? $d . ' ' . $monto($o->monto_pagado) : '—' }}</td>
                                <td><span class="badge {{ $o->claseBadgePago() }}">{{ $o->estadoPagoCliente()[0] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @else
                <div class="card-body text-success"><i class="bi bi-check-circle"></i> Todo en orden.</div>
            @endif
        </div>
    @endforeach

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Referencias usadas en más de un pedido <span class="badge bg-danger">{{ $repetidas->count() }}</span></h5></div>
        @if ($repetidas->isNotEmpty())
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Referencia</th><th>Veces</th><th>Pedidos</th></tr></thead>
                <tbody>@foreach ($repetidas as $r)
                    <tr><td>{{ $r->transaccion_id }}</td><td>{{ $r->veces }}</td>
                        <td>@foreach (explode(',', $r->pedidos) as $pid)<a href="{{ route('admin.pedidos.show', $pid) }}" class="me-2">#{{ $pid }}</a>@endforeach</td></tr>
                @endforeach</tbody>
            </table></div>
        @else
            <div class="card-body text-success"><i class="bi bi-check-circle"></i> No hay referencias repetidas.</div>
        @endif
    </div>
@endsection
