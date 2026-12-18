@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Mis recibos</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Mis recibos</li>
                </ol>
            </nav>
        </div>
    </div>

    <section id="account" class="account section">
        <div class="container" data-aos="fade-up" data-aos-delay="100">
            <div class="row g-4">
                <div class="col-lg-3">@include('web._menu_cliente', ['activo' => 'recibos'])</div>

                <div class="col-lg-9">
                    <p class="text-muted small mb-3">Tus recibos se generan automáticamente cuando confirmamos un pago. Son comprobantes de tu compra y no reemplazan una factura fiscal.</p>

                    <form method="GET" action="{{ route('web.recibos.index') }}" class="cl-card cl-filtros p-3 mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="r_numero">N.º de recibo</label>
                                <input type="text" id="r_numero" name="numero" class="form-control" value="{{ $filtros['numero'] ?? '' }}" placeholder="REC-000125">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="r_pedido">N.º de pedido</label>
                                <input type="text" id="r_pedido" name="pedido" class="form-control" value="{{ $filtros['pedido'] ?? '' }}" placeholder="125">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="r_desde">Desde</label>
                                <input type="date" id="r_desde" name="desde" class="form-control" value="{{ $filtros['desde'] ?? '' }}">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="r_hasta">Hasta</label>
                                <input type="date" id="r_hasta" name="hasta" class="form-control" value="{{ $filtros['hasta'] ?? '' }}">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="r_metodo">Método de pago</label>
                                <select id="r_metodo" name="metodo" class="form-select">
                                    <option value="">Todos</option>
                                    @foreach ($metodos as $m)<option value="{{ $m }}" @selected(($filtros['metodo'] ?? '') === $m)>{{ $m }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="r_estado">Estado del pago</label>
                                <select id="r_estado" name="estado" class="form-select">
                                    <option value="">Todos</option>
                                    <option value="pagado" @selected(($filtros['estado'] ?? '') === 'pagado')>Pagado</option>
                                    <option value="reembolsado" @selected(($filtros['estado'] ?? '') === 'reembolsado')>Reembolsado</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6 d-flex gap-2">
                                <button class="btn btn-dark flex-grow-1"><i class="bi bi-search"></i> Buscar</button>
                                @if (! empty(array_filter($filtros ?? [])))<a href="{{ route('web.recibos.index') }}" class="btn btn-outline-dark">Limpiar</a>@endif
                            </div>
                        </div>
                        @if ($errors->any())<div class="text-danger small mt-2">{{ $errors->first() }}</div>@endif
                    </form>
                    @include('recibos._selector_formato')

                    <div class="cl-card">
                        @if ($recibos->isEmpty())
                            <div class="cl-vacio"><i class="bi bi-receipt"></i>
                                @if (! empty(array_filter($filtros ?? []))) No encontramos recibos con esos filtros. @else Todavía no tienes recibos: aparecen cuando se confirma el pago de una compra. @endif
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table cl-tabla align-middle mb-0">
                                    <thead><tr><th>Recibo</th><th>Pedido</th><th>Fecha</th><th class="text-end">Importe</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                                    <tbody>
                                        @foreach ($recibos as $recibo)
                                            @php $reembolsado = $recibo->orden && $recibo->orden->estado_orden === \App\Models\Orden::ESTADO_DEVUELTA; @endphp
                                            <tr>
                                                <td class="fw-semibold">{{ $recibo->numero }}<div class="small text-muted fw-normal">{{ $recibo->metodo_pago }}</div></td>
                                                <td><a href="{{ route('web.pedidos.show', $recibo->orden_id) }}">#{{ $recibo->orden_id }}</a></td>
                                                <td>{{ $recibo->emitido_at->format('d/m/Y') }}<div class="small text-muted">{{ $recibo->emitido_at->format('H:i') }}</div></td>
                                                <td class="text-end">{{ $recibo->divisa }} {{ number_format((float) $recibo->total, 2, '.', ',') }}</td>
                                                <td><span class="badge {{ $reembolsado ? 'bg-dark' : 'bg-success' }}">{{ $reembolsado ? 'Reembolsado' : 'Pagado' }}</span></td>
                                                <td class="text-end">
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="{{ route('web.recibos.show', $recibo->id) }}" target="_blank" class="js-formato btn btn-outline-dark" title="Ver recibo"><i class="bi bi-eye"></i></a>
                                                        <a href="{{ route('web.recibos.pdf', $recibo->id) }}" class="js-formato btn btn-outline-dark" title="Descargar PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                                        <a href="{{ route('web.recibos.imprimir', $recibo->id) }}" target="_blank" class="js-formato btn btn-outline-dark" title="Imprimir"><i class="bi bi-printer"></i></a>
                                                        <button type="button" class="btn btn-outline-dark dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-label="Más opciones"></button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            <li><form method="POST" action="{{ route('web.recibos.correo', $recibo->id) }}">@csrf
                                                                <button class="dropdown-item"><i class="bi bi-envelope me-2"></i>Reenviar por correo</button></form></li>
                                                            <li><form method="POST" action="{{ route('web.recibos.whatsapp', $recibo->id) }}">@csrf
                                                                <button class="dropdown-item"><i class="bi bi-whatsapp me-2"></i>Pedir por WhatsApp</button></form></li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    @if ($recibos->hasPages())
                        <div class="d-flex justify-content-center mt-4">{{ $recibos->links('pagination::bootstrap-5') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
