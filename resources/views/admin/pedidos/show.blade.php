@extends('layouts.admin')

@section('content')
    @php
        $divisa = $ajuste->divisa ?? '';
        $ganancia = $orden->ganancia();
        $subtotalBase = 0;
    @endphp

    @php
        $seg = $orden->seguimiento();
        $wa = $orden->usuario ? \App\Models\Ajuste::enlaceWhatsapp($orden->usuario->numeroWhatsapp()) : null;
        $siguiente = $orden->siguienteEstado();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="mb-0">Pedido #{{ $orden->id }}
            <span class="badge {{ $orden->claseBadgePago() }} fs-6 align-middle">{{ $orden->etiquetaPago() }}</span>
            <span class="badge {{ $orden->claseBadgeOrden() }} fs-6 align-middle">{{ $orden->estado_orden }}</span>
        </h1>
        <div class="d-flex flex-wrap gap-2">
            @if ($siguiente)
                <form action="{{ url('/admin/pedido/' . $orden->id . '/estado') }}" method="POST">
                    @csrf @method('PUT')
                    <input type="hidden" name="estado_orden" value="{{ $siguiente }}">
                    <button class="btn btn-primary"><i class="bi bi-arrow-right-circle"></i> {{ $siguiente === 'Enviada' ? 'Marcar como enviada' : 'Marcar como entregada' }}</button>
                </form>
            @endif
            <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
            <a href="{{ url('/admin/pedidos') }}" class="btn btn-secondary">Volver</a>
        </div>
    </div>
    <hr>

    {{-- Seguimiento --}}
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between text-center flex-wrap gap-2">
                @foreach ($seg['pasos'] as $paso)
                    @php
                        $clase = match ($paso['estado']) { 'hecho' => 'text-success', 'actual' => 'text-primary fw-bold', default => 'text-muted' };
                        $icono = match ($paso['estado']) { 'hecho' => 'bi-check-circle-fill', 'actual' => 'bi-record-circle', default => 'bi-circle' };
                    @endphp
                    <div class="flex-fill {{ $clase }}">
                        <i class="bi {{ $icono }} fs-4"></i>
                        <div class="small">{{ $paso['etiqueta'] }}</div>
                        @if ($paso['fecha'] && $paso['estado'] === 'hecho')<div class="small text-muted">{{ $paso['fecha']->format('d/m H:i') }}</div>@endif
                    </div>
                @endforeach
            </div>
            @if ($seg['cancelado'])
                <div class="alert alert-danger mt-3 mb-0 py-2"><i class="bi bi-x-octagon"></i> Este pedido fue cancelado o su pago rechazado.
                    @if ($orden->nota_admin) Motivo: {{ $orden->nota_admin }} @endif</div>
            @endif
        </div>
    </div>

    <div class="row">
        {{-- Productos --}}
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4>Productos</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th>Precio</th>
                                    <th>Costo</th>
                                    <th>Subtotal</th>
                                    <th>Ganancia</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orden->detalles as $detalle)
                                    @php
                                        $subtotal = (float) $detalle->precio * $detalle->cantidad;
                                        $subtotalBase += $subtotal;
                                        $gananciaLinea = $detalle->costo !== null
                                            ? ((float) $detalle->precio - (float) $detalle->costo) * $detalle->cantidad
                                            : null;
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @php $foto = optional(optional($detalle->producto)->imagenes)->first(); @endphp
                                                @if ($foto)
                                                    <img src="{{ asset('storage/' . $foto->imagen) }}" alt="" width="42" height="42" class="rounded" style="object-fit:cover">
                                                @endif
                                                <div>
                                                    {{ $detalle->producto->nombre ?? 'Producto eliminado' }}
                                                    @if ($detalle->producto && $detalle->producto->trashed())<span class="badge bg-secondary">Retirado</span>@endif
                                                    <small class="d-block text-muted">{{ $detalle->producto->codigo ?? '' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">{{ $detalle->cantidad }}</td>
                                        <td>{{ $divisa }} {{ number_format($detalle->precio, 2, '.', '') }}</td>
                                        <td>{{ $detalle->costo !== null ? $divisa . ' ' . number_format($detalle->costo, 2, '.', '') : '—' }}</td>
                                        <td>{{ $divisa }} {{ number_format($subtotal, 2, '.', '') }}</td>
                                        <td>{{ $gananciaLinea !== null ? $divisa . ' ' . number_format($gananciaLinea, 2, '.', '') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="4" class="text-end">Subtotal en {{ $divisa }}</th>
                                    <th colspan="2">{{ $divisa }} {{ number_format($subtotalBase, 2, '.', '') }}</th>
                                </tr>
                                <tr>
                                    <th colspan="4" class="text-end">Total cobrado</th>
                                    <th colspan="2">
                                        {{ $orden->divisa }} {{ number_format($orden->total, 2, '.', '') }}
                                        @if ($orden->tipo_cambio)
                                            <small class="text-muted d-block">
                                                Tipo de cambio usado: {{ rtrim(rtrim(number_format($orden->tipo_cambio, 4, '.', ''), '0'), '.') }}
                                            </small>
                                        @endif
                                    </th>
                                </tr>
                                <tr>
                                    <th colspan="4" class="text-end">Ganancia de la orden</th>
                                    <th colspan="2">
                                        @if ($ganancia !== null)
                                            <span class="text-success">{{ $divisa }} {{ number_format($ganancia, 2, '.', '') }}</span>
                                        @else
                                            <span class="text-muted">No disponible (pedido anterior sin costos guardados)</span>
                                        @endif
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Datos y acciones --}}
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4>Datos del pedido</h4>
                </div>
                <div class="card-body">
                    <p class="mb-1"><b>Cliente:</b> {{ $orden->usuario->name ?? ($orden->cliente_nombre ?: 'Usuario eliminado') }}</p>
                    <p class="mb-1"><b>Correo:</b> {{ $orden->usuario->email ?? '—' }}</p>
                    @if ($orden->usuario && $orden->usuario->numeroWhatsapp())
                        <p class="mb-1"><b>Teléfono:</b> {{ $orden->usuario->numeroWhatsapp() }}
                            @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm ms-1"><i class="bi bi-whatsapp"></i> Escribir</a>@endif
                        </p>
                    @endif
                    <p class="mb-1"><b>Fecha:</b> {{ $orden->created_at->format('d/m/Y H:i') }}</p>
                    <p class="mb-1"><b>Método de pago:</b> {{ $orden->etiquetaMetodo() }}@if ($orden->esTarjeta()) <small class="text-muted">(procesada por PayPal)</small>@endif</p>
                    <p class="mb-1"><b>Referencia:</b> <span class="text-break">{{ $orden->transaccion_id }}</span></p>
                    <p class="mb-1"><b>Origen:</b> {{ $orden->esMostrador() ? 'Venta de mostrador' : 'Tienda online' }}</p>
                    <p class="mb-1"><b>Envío:</b> {{ $orden->direccion_envio }}</p>
                    <p class="mb-1"><b>Pago:</b> <span class="badge {{ $orden->claseBadgePago() }}">{{ $orden->etiquetaPago() }}</span></p>
                    <p class="mb-1"><b>Estado:</b> <span class="badge {{ $orden->claseBadgeOrden() }}">{{ $orden->estado_orden }}</span></p>
                    @if ($orden->verificado_at)
                        <p class="mb-1"><b>Verificado por:</b> {{ $orden->verificador->name ?? '—' }}
                            ({{ $orden->verificado_at->format('d/m/Y H:i') }})</p>
                    @endif
                    @if ($orden->nota_admin)
                        <p class="mb-0"><b>Motivo del rechazo:</b> {{ $orden->nota_admin }}</p>
                    @endif
                </div>
            </div>

            {{-- Datos del pago QR declarados por el cliente --}}
            @if ($orden->esQr() && ! $orden->esMostrador())
                <div class="card">
                    <div class="card-header"><h4>Pago QR declarado</h4></div>
                    <div class="card-body">
                        @php $coincide = $orden->monto_pagado !== null && abs((float) $orden->monto_pagado - (float) $orden->total) <= 0.01; @endphp
                        <p class="mb-1"><b>Monto declarado:</b>
                            {{ $orden->monto_pagado !== null ? $orden->divisa . ' ' . number_format($orden->monto_pagado, 2, '.', '') : '—' }}
                            @if ($orden->monto_pagado !== null)
                                <span class="badge {{ $coincide ? 'bg-success' : 'bg-danger' }}">{{ $coincide ? 'Coincide con el total' : 'No coincide' }}</span>
                            @endif
                        </p>
                        @if ($orden->vence_at && $orden->pagoPendiente())
                            <p class="mb-1"><b>Vence:</b> {{ $orden->vence_at->format('d/m/Y H:i') }} (si no se verifica, se cancela y el stock vuelve)</p>
                        @endif
                        @if ($orden->fecha_pago)
                            <p class="mb-1"><b>Fecha del pago (según el cliente):</b> {{ $orden->fecha_pago->format('d/m/Y') }}
                                @if ($orden->comprobante_subido_at)<span class="text-muted small">· comprobante subido el {{ $orden->comprobante_subido_at->format('d/m/Y H:i') }}</span>@endif</p>
                        @endif
                        @if ($orden->comprobante)
                            <a href="{{ asset('storage/' . $orden->comprobante) }}" target="_blank" rel="noopener">
                                <img src="{{ asset('storage/' . $orden->comprobante) }}" alt="Comprobante" class="img-fluid rounded border mt-2" style="max-height:220px">
                            </a>
                        @else
                            <p class="text-muted small mb-0">El cliente no adjuntó foto del comprobante.</p>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Recibo --}}
            @if ($orden->recibo)
                @can('recibos.ver')
                    <div class="card">
                        <div class="card-header"><h4 class="mb-0">Recibo</h4></div>
                        <div class="card-body">
                            <p class="mb-2">N.º <strong>{{ $orden->recibo->numero }}</strong> · emitido el {{ $orden->recibo->emitido_at->format('d/m/Y H:i') }}</p>
                            <a href="{{ route('admin.recibos.ver', $orden->recibo->id) }}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-eye"></i> Ver</a>
                            <a href="{{ route('admin.recibos.imprimir', $orden->recibo->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Imprimir</a>
                            <a href="{{ route('admin.recibos.pdf', $orden->recibo->id) }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                        </div>
                    </div>
                @endcan
            @endif

            {{-- Devoluciones --}}
            @if ($orden->estado_pago === \App\Models\Orden::PAGO_COMPLETADO)
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Devoluciones</h4>
                        @can('devoluciones.gestionar')
                            @if ($orden->estado_orden !== \App\Models\Orden::ESTADO_DEVUELTA)
                                <a href="{{ route('admin.devoluciones.create', $orden->id) }}" class="btn btn-sm btn-outline-danger">Registrar devolución</a>
                            @endif
                        @endcan
                    </div>
                    <div class="card-body">
                        @forelse ($orden->devoluciones as $dev)
                            <p class="mb-1 small">{{ $dev->fecha->format('d/m/Y') }} - {{ $dev->motivo }}
                                <span class="text-danger">({{ $divisa }} {{ number_format($dev->monto_reembolsado, 2, '.', '') }} reembolsado)</span></p>
                        @empty
                            <p class="text-muted small mb-0">Este pedido no tiene devoluciones.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            @if ($orden->pagoPendiente())
                <div class="card">
                    <div class="card-header">
                        <h4>Verificar pago</h4>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">
                            Revisa en tu banco que llegó {{ $orden->divisa }} {{ number_format($orden->total, 2, '.', '') }}
                            con la referencia <b>{{ $orden->transaccion_id }}</b>.
                        </p>

                        <form action="{{ url('/admin/pedido/' . $orden->id . '/confirmar') }}" method="POST"
                            onsubmit="return confirm('¿Confirmas que el pago ya llegó a tu cuenta?')">
                            @csrf
                            <button type="submit" class="btn btn-success w-100 mb-3">
                                <i class="bi bi-check-circle"></i> Confirmar pago
                            </button>
                        </form>

                        <form action="{{ url('/admin/pedido/' . $orden->id . '/rechazar') }}" method="POST"
                            onsubmit="return confirm('¿Rechazar este pago? Se cancela el pedido y se devuelve el stock.')">
                            @csrf
                            <label for="nota_admin" class="form-label">Motivo del rechazo (lo verá el cliente)</label>
                            <textarea name="nota_admin" id="nota_admin" class="form-control mb-2" rows="2"
                                maxlength="255" placeholder="Ej.: No encontramos el pago con esa referencia"></textarea>
                            @error('nota_admin')
                                <small class="text-danger d-block mb-2">{{ $message }}</small>
                            @enderror
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="bi bi-x-circle"></i> Rechazar pago
                            </button>
                        </form>
                    </div>
                </div>
            @elseif ($orden->estado_pago === \App\Models\Orden::PAGO_COMPLETADO)
                <div class="card">
                    <div class="card-header">
                        <h4>Estado del pedido</h4>
                    </div>
                    <div class="card-body">
                        <form action="{{ url('/admin/pedido/' . $orden->id . '/estado') }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="input-group">
                                <select name="estado_orden" class="form-select">
                                    @foreach (\App\Models\Orden::ESTADOS_ORDEN as $estadoOrden)
                                        <option value="{{ $estadoOrden }}" {{ $orden->estado_orden === $estadoOrden ? 'selected' : '' }}>
                                            {{ $estadoOrden }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary">Actualizar</button>
                            </div>
                            @error('estado_orden')
                                <small class="text-danger d-block mt-1">{{ $message }}</small>
                            @enderror
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
