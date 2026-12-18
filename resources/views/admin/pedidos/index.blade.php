@extends('layouts.admin')

@section('content')
    <h1>Pedidos</h1>
    <hr>

    @php
        $divisa = $ajuste->divisa ?? '';
        $tabs = [
            '' => 'Todos',
            'PENDIENTE' => 'Por verificar',
            'COMPLETED' => 'Pagados',
            'RECHAZADO' => 'Rechazados',
        ];
        $hayFiltros = $buscar !== '' || $envio || $metodo || $desde || $hasta || $orden === 'antiguos';
    @endphp

    {{-- Resumen: qué hay que hacer hoy --}}
    <div class="row">
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.pedidos.index', ['estado' => 'PENDIENTE']) }}" class="text-decoration-none">
                <div class="card {{ $resumen['pendientes'] > 0 ? 'border-warning' : '' }}"><div class="card-body py-3">
                    <div class="text-muted small">Pagos por verificar</div>
                    <div class="fs-3 fw-bold {{ $resumen['pendientes'] > 0 ? 'text-warning' : '' }}">{{ $resumen['pendientes'] }}</div>
                </div></div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.pedidos.index', ['estado' => 'COMPLETED', 'envio' => 'Procesando']) }}" class="text-decoration-none">
                <div class="card"><div class="card-body py-3">
                    <div class="text-muted small">Por preparar y enviar</div>
                    <div class="fs-3 fw-bold">{{ $resumen['por_preparar'] }}</div>
                </div></div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.pedidos.index', ['estado' => 'COMPLETED', 'envio' => 'Enviada']) }}" class="text-decoration-none">
                <div class="card"><div class="card-body py-3">
                    <div class="text-muted small">En camino</div>
                    <div class="fs-3 fw-bold">{{ $resumen['en_camino'] }}</div>
                </div></div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card"><div class="card-body py-3">
                <div class="text-muted small">Vendido hoy ({{ $resumen['pedidos_hoy'] }} pedidos)</div>
                <div class="fs-3 fw-bold text-success">{{ $divisa }} {{ number_format($resumen['ventas_hoy'], 0, '.', '') }}</div>
            </div></div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>Pedidos registrados
                        @if ($pendientes > 0)
                            <span class="badge bg-warning text-dark ms-2">{{ $pendientes }} por verificar</span>
                        @endif
                    </h4>
                </div>
                <div class="card-body">
                    {{-- Estado de pago --}}
                    <div class="btn-group mb-3" role="group">
                        @foreach ($tabs as $clave => $titulo)
                            <a href="{{ request()->fullUrlWithQuery(['estado' => $clave === '' ? null : $clave, 'page' => null]) }}"
                                class="btn {{ ($estado ?? '') === (string) $clave ? 'btn-primary' : 'btn-outline-primary' }}">
                                {{ $titulo }}
                            </a>
                        @endforeach
                    </div>

                    {{-- Filtros --}}
                    <form action="{{ url('/admin/pedidos') }}" method="GET" class="row g-2 align-items-end">
                        @if ($estado)<input type="hidden" name="estado" value="{{ $estado }}">@endif
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small mb-1">Buscar</label>
                            <input aria-label="Buscar" type="text" name="buscar" class="form-control" placeholder="Nro, cliente, correo o referencia..." value="{{ $buscar }}">
                        </div>
                        <div class="col-lg-2 col-md-3 col-6">
                            <label class="form-label small mb-1">Envío</label>
                            <select aria-label="Envío" name="envio" class="form-select">
                                <option value="">Todos</option>
                                @foreach (['Procesando', 'Enviada', 'Entregada', 'Cancelada', 'Devuelta'] as $e)
                                    <option value="{{ $e }}" @selected($envio === $e)>{{ $e }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-6">
                            <label class="form-label small mb-1">Método de pago</label>
                            <select aria-label="Método de pago" name="metodo" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($metodos as $m)
                                    <option value="{{ $m }}" @selected($metodo === $m)>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-6">
                            <label class="form-label small mb-1">Desde</label>
                            <input type="date" name="desde" aria-label="Desde" class="form-control" value="{{ $desde }}">
                        </div>
                        <div class="col-lg-2 col-md-3 col-6">
                            <label class="form-label small mb-1">Hasta</label>
                            <input type="date" name="hasta" aria-label="Hasta" class="form-control" value="{{ $hasta }}">
                        </div>
                        <div class="col-lg-1 col-md-3 col-6">
                            <label class="form-label small mb-1">Orden</label>
                            <select aria-label="Orden" name="orden" class="form-select">
                                <option value="recientes" @selected($orden === 'recientes')>Nuevos</option>
                                <option value="antiguos" @selected($orden === 'antiguos')>Antiguos</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Filtrar</button>
                            @if ($hayFiltros)
                                <a href="{{ route('admin.pedidos.index', array_filter(['estado' => $estado])) }}" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> Limpiar filtros</a>
                            @endif
                        </div>
                    </form>

                    <div class="table-responsive mt-3">
                        <table class="table table-bordered table-hover table-sm align-middle table-apilar">
                            <thead>
                                <tr>
                                    <th>Pedido</th>
                                    <th>Cliente</th>
                                    <th>Pago</th>
                                    <th>Total</th>
                                    <th>Estado del pago</th>
                                    <th>Envío</th>
                                    <th style="min-width:210px">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($ordenes as $o)
                                    @php $siguiente = $o->siguienteEstado(); @endphp
                                    <tr class="{{ $o->pagoPendiente() ? 'table-warning' : '' }}">
                                        <td>
                                            <strong>#{{ $o->id }}</strong>
                                            <small class="d-block text-muted">{{ $o->created_at->format('d/m/Y H:i') }}</small>
                                            <small class="d-block text-muted">{{ (int) $o->unidades }} {{ (int) $o->unidades === 1 ? 'unidad' : 'unidades' }}</small>
                                        </td>
                                        <td>
                                            {{ $o->usuario->name ?? ($o->cliente_nombre ?: 'Usuario eliminado') }}
                                            <small class="text-muted d-block">{{ $o->usuario->email ?? '' }}</small>
                                            @if ($o->esMostrador())<span class="badge bg-secondary">Mostrador</span>@endif
                                        </td>
                                        <td>
                                            {{ $o->etiquetaMetodo() }}
                                            @if ($o->comprobante)<i class="bi bi-image text-success" title="Tiene comprobante"></i>@endif
                                            <small class="d-block text-muted text-break">{{ $o->transaccion_id }}</small>
                                        </td>
                                        <td>
                                            {{ $o->divisa }} {{ number_format($o->total, 2, '.', '') }}
                                            @if ($o->esQr() && $o->pagoPendiente() && $o->monto_pagado !== null && abs((float) $o->monto_pagado - (float) $o->total) > 0.01)
                                                <span class="badge bg-danger d-block mt-1" title="El monto que declaró el cliente no coincide">Monto no coincide</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $o->claseBadgePago() }}">{{ $o->etiquetaPago() }}</span>
                                            @if ($o->pagoPendiente() && $o->vence_at)
                                                <small class="d-block text-muted">Vence {{ $o->vence_at->diffForHumans() }}</small>
                                            @endif
                                        </td>
                                        <td><span class="badge {{ $o->claseBadgeOrden() }}">{{ $o->estado_orden }}</span></td>
                                        <td>
                                            <a href="{{ url('/admin/pedido/' . $o->id) }}" class="btn btn-info btn-sm"><i class="bi bi-eye"></i> Ver</a>

                                            @if ($o->pagoPendiente())
                                                <form action="{{ url('/admin/pedido/' . $o->id . '/confirmar') }}" method="POST" class="d-inline"
                                                    onsubmit="return confirm('¿Confirmas que el pago del pedido #{{ $o->id }} ya llegó a tu cuenta?')">
                                                    @csrf
                                                    <button class="btn btn-success btn-sm" title="Confirmar pago"><i class="bi bi-check-circle"></i> Confirmar</button>
                                                </form>
                                            @elseif ($siguiente)
                                                <form action="{{ url('/admin/pedido/' . $o->id . '/estado') }}" method="POST" class="d-inline">
                                                    @csrf @method('PUT')
                                                    <input type="hidden" name="estado_orden" value="{{ $siguiente }}">
                                                    <button class="btn btn-outline-primary btn-sm" title="Pasar a {{ $siguiente }}">
                                                        <i class="bi bi-arrow-right-circle"></i> {{ $siguiente === 'Enviada' ? 'Marcar enviada' : 'Marcar entregada' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">No hay pedidos para mostrar con estos filtros.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($ordenes->hasPages())
                        <div class="d-flex justify-content-between align-items-center mt-4 px-3">
                            <div class="text-muted">
                                Mostrando {{ $ordenes->firstItem() }} a {{ $ordenes->lastItem() }} de {{ $ordenes->total() }} registros
                            </div>
                            <div>
                                {{ $ordenes->links('pagination::bootstrap-4') }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
