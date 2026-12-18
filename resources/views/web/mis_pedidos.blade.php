@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Mis pedidos</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Mis pedidos</li>
                </ol>
            </nav>
        </div>
    </div>

    <section id="account" class="account section">
        <div class="container" data-aos="fade-up" data-aos-delay="100">
            <div class="row g-4">
                <div class="col-lg-3">@include('web._menu_cliente', ['activo' => 'pedidos'])</div>

                <div class="col-lg-9">
                    {{-- Filtros --}}
                    <form method="GET" action="{{ route('web.pedidos.index') }}" class="cl-card cl-filtros p-3 mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="f_numero">N.º de pedido</label>
                                <input type="text" id="f_numero" name="numero" class="form-control" value="{{ $filtros['numero'] ?? '' }}" placeholder="Ej: 125">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="f_comprobante">N.º de comprobante</label>
                                <input type="text" id="f_comprobante" name="comprobante" class="form-control" value="{{ $filtros['comprobante'] ?? '' }}" placeholder="Ej: 0045871" maxlength="100">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="f_estado">Estado</label>
                                <select id="f_estado" name="estado" class="form-select">
                                    <option value="">Todos</option>
                                    @foreach (['pendiente' => 'Pago en verificación', 'proceso' => 'En preparación', 'enviado' => 'Enviados', 'entregado' => 'Entregados', 'cancelado' => 'Cancelados'] as $k => $v)
                                        <option value="{{ $k }}" @selected(($filtros['estado'] ?? '') === $k)>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="f_desde">Desde</label>
                                <input type="date" id="f_desde" name="desde" class="form-control" value="{{ $filtros['desde'] ?? '' }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="f_hasta">Hasta</label>
                                <input type="date" id="f_hasta" name="hasta" class="form-control" value="{{ $filtros['hasta'] ?? '' }}">
                            </div>
                            <div class="col-12 col-md-2 d-flex gap-2">
                                <button class="btn btn-dark flex-grow-1"><i class="bi bi-search"></i> Buscar</button>
                                @if (! empty(array_filter($filtros ?? [])))
                                    <a href="{{ route('web.pedidos.index') }}" class="btn btn-outline-dark" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
                                @endif
                            </div>
                        </div>
                        @if ($errors->any())<div class="text-danger small mt-2">{{ $errors->first() }}</div>@endif
                    </form>

                    @forelse ($ordenes as $orden)
                        @php [$etPago, $clPago] = $orden->estadoPagoCliente(); @endphp
                        <div class="cl-card mb-3">
                            <div class="cl-head pb-2">
                                <div>
                                    <a href="{{ route('web.pedidos.show', $orden->id) }}" class="fw-bold">Pedido #{{ $orden->id }}</a>
                                    <span class="text-muted small ms-2">{{ $orden->created_at->format('d/m/Y H:i') }}</span>
                                </div>
                                <div>
                                    <span class="badge {{ $clPago }}">Pago: {{ $etPago }}</span>
                                    @if ($orden->estado_pago === \App\Models\Orden::PAGO_COMPLETADO)<span class="badge {{ $orden->claseBadgeOrden() }}">{{ $orden->estado_orden }}</span>@endif
                                </div>
                            </div>
                            <div class="cl-body pt-2">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                    <div class="cl-miniaturas">
                                        @foreach ($orden->detalles->take(5) as $detalle)
                                            @php $img = $detalle->producto?->imagenes->first()->imagen ?? null; @endphp
                                            @if ($img)<img src="{{ asset('storage/' . $img) }}" alt="{{ $detalle->producto->nombre ?? '' }}" title="{{ $detalle->cantidad }} × {{ $detalle->producto->nombre ?? 'Producto' }}" loading="lazy">
                                            @else<span class="mas" title="{{ $detalle->producto->nombre ?? 'Producto' }}"><i class="bi bi-image"></i></span>@endif
                                        @endforeach
                                        @if ($orden->detalles->count() > 5)<span class="mas">+{{ $orden->detalles->count() - 5 }}</span>@endif
                                    </div>
                                    <div class="text-md-end">
                                        <div class="small text-muted">{{ $orden->detalles->sum('cantidad') }} {{ $orden->detalles->sum('cantidad') === 1 ? 'producto' : 'productos' }} · {{ $orden->metodo_pago }}</div>
                                        <div class="fs-5 fw-bold">{{ $orden->divisa }} {{ number_format($orden->total, 2, '.', '') }}</div>
                                    </div>
                                </div>

                                <div class="my-3">@include('web._seguimiento', ['orden' => $orden, 'compacto' => true])</div>

                                @if ($orden->metodo_pago === 'QR')
                                    <div class="small mb-2">
                                        N.º de comprobante: <strong>{{ $orden->transaccion_id }}</strong>
                                        @if ($orden->comprobante)
                                            <span class="badge bg-success ms-1"><i class="bi bi-check-circle"></i> Imagen del comprobante enviada{{ $orden->comprobante_subido_at ? ' el ' . $orden->comprobante_subido_at->format('d/m/Y H:i') : '' }}</span>
                                        @else
                                            <span class="badge bg-warning text-dark ms-1"><i class="bi bi-exclamation-circle"></i> Imagen del comprobante no enviada</span>
                                            @if ($orden->pagoPendiente())
                                                <a href="{{ route('web.pedidos.show', $orden->id) }}" class="ms-1">Subirla ahora</a>
                                            @endif
                                        @endif
                                    </div>
                                @endif

                                @if ($orden->pagoPendiente())
                                    <div class="alert alert-warning py-2 mb-2 small">Estamos verificando tu pago. Te avisaremos cuando esté confirmado.</div>
                                @elseif ($orden->estado_pago === \App\Models\Orden::PAGO_RECHAZADO && $orden->nota_admin && ! $orden->vencido())
                                    <div class="alert alert-danger py-2 mb-2 small">Motivo: {{ $orden->nota_admin }}</div>
                                @endif

                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('web.pedidos.show', $orden->id) }}" class="btn btn-sm btn-dark">Ver detalle</a>
                                    @if ($orden->recibo)
                                        <a href="{{ route('web.recibos.show', $orden->recibo->id) }}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="bi bi-receipt"></i> Ver recibo</a>
                                        <a href="{{ route('web.recibos.pdf', $orden->recibo->id) }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="cl-card"><div class="cl-vacio">
                            <i class="bi bi-bag"></i>
                            @if (filled($filtros['comprobante'] ?? null))
                                No encontramos ningún pedido tuyo con el comprobante «{{ $filtros['comprobante'] }}».<br>
                                <small>Revisa el número o, si aún no registraste tu pago, hazlo desde el carrito.</small><br><a href="{{ route('web.pedidos.index') }}">Quitar filtros</a>
                            @elseif (! empty(array_filter($filtros ?? [])))
                                No hay pedidos con esos filtros.<br><a href="{{ route('web.pedidos.index') }}">Quitar filtros</a>
                            @else
                                Aún no tienes pedidos.<br><a href="{{ url('/') }}" class="btn btn-dark btn-sm mt-2">Ir a la tienda</a>
                            @endif
                        </div></div>
                    @endforelse

                    @if ($ordenes->hasPages())
                        <div class="d-flex justify-content-center mt-4">{{ $ordenes->links('pagination::bootstrap-5') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
