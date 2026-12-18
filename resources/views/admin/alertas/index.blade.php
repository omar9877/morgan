@extends('layouts.admin')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center">
        <h1>Alertas y notificaciones</h1>
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('admin.alertas.leer_todas') }}">@csrf<button class="btn btn-outline-secondary btn-sm">Marcar todas como leídas</button></form>
            <form method="POST" action="{{ route('admin.alertas.sincronizar') }}">@csrf<button class="btn btn-primary btn-sm"><i class="bi bi-arrow-repeat"></i> Actualizar alertas</button></form>
        </div>
    </div>
    <hr>

    <div class="row">
        @foreach (['alta' => ['Prioridad alta', 'danger'], 'media' => ['Prioridad media', 'warning'], 'baja' => ['Informativas', 'info']] as $clave => [$etiqueta, $color])
            <div class="col-md-4">
                <a href="{{ route('admin.alertas.index', ['prioridad' => $clave]) }}" class="text-decoration-none">
                    <div class="card border-{{ $color }}"><div class="card-body py-3 d-flex justify-content-between align-items-center"><span>{{ $etiqueta }}</span><h3 class="mb-0 text-{{ $color }}">{{ $conteo[$clave] }}</h3></div></div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <ul class="nav nav-pills mb-3">
                <li class="nav-item"><a class="nav-link {{ $estado === 'activas' ? 'active' : '' }}" href="{{ route('admin.alertas.index', ['estado' => 'activas']) }}">Activas</a></li>
                <li class="nav-item"><a class="nav-link {{ $estado === 'resueltas' ? 'active' : '' }}" href="{{ route('admin.alertas.index', ['estado' => 'resueltas']) }}">Resueltas</a></li>
            </ul>

            @forelse ($alertas as $a)
                <div class="d-flex justify-content-between align-items-start border-bottom py-3 {{ $a->leida_at || $a->resuelta_at ? '' : 'bg-light' }}">
                    <div class="d-flex">
                        <span class="badge {{ $a->claseBadge() }} me-3 align-self-start p-2"><i class="bi {{ $a->icono() }}"></i></span>
                        <div>
                            <div class="fw-semibold">{{ $a->titulo }} <span class="badge bg-secondary ms-1">{{ \App\Models\Alerta::TIPOS[$a->tipo] ?? $a->tipo }}</span></div>
                            <div class="text-muted small">{{ $a->mensaje }}</div>
                            <div class="small mt-1">
                                <span class="text-muted">{{ $a->created_at->format('d/m/Y H:i') }}</span>
                                @if ($a->producto_id)<a href="{{ route('admin.inventario.historial', $a->producto_id) }}" class="ms-2">Ver producto</a>@endif
                                @if ($a->orden_id)<a href="{{ route('admin.pedidos.show', $a->orden_id) }}" class="ms-2">Ver pedido</a>@endif
                            </div>
                        </div>
                    </div>
                    @if (! $a->resuelta_at)
                        <div class="text-nowrap">
                            @unless ($a->leida_at)<form method="POST" action="{{ route('admin.alertas.leer', $a->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary">Leída</button></form>@endunless
                            <form method="POST" action="{{ route('admin.alertas.resolver', $a->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-success">Resolver</button></form>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-center text-muted my-4">No hay alertas {{ $estado === 'resueltas' ? 'resueltas' : 'activas' }}.</p>
            @endforelse

            {{ $alertas->links('pagination::bootstrap-4') }}
            <p class="small text-muted mt-3 mb-0">Las alertas de stock y de pagos pendientes se resuelven solas cuando el problema desaparece (por ejemplo, al reponer el producto).</p>
        </div>
    </div>
@endsection
