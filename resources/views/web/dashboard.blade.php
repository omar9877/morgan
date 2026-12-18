@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Mi panel</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Mi panel</li>
                </ol>
            </nav>
        </div>
    </div>

    <section id="account" class="account section">
        <div class="container" data-aos="fade-up" data-aos-delay="100">
            <div class="row g-4">
                <div class="col-lg-3">
                    @include('web._menu_cliente', ['activo' => 'perfil'])
                </div>

                <div class="col-lg-9">
                    @php
                        $divisa = $ajuste->divisa;
                        $hora = (int) now()->format('G');
                        $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
                    @endphp

                    {{-- Bienvenida --}}
                    <div class="cl-hero mb-4">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            @if ($usuario->fotoUrl())
                                <img src="{{ $usuario->fotoUrl() }}" alt="Tu foto" class="cl-avatar">
                            @else
                                <span class="cl-avatar">{{ $usuario->iniciales() }}</span>
                            @endif
                            <div class="flex-grow-1">
                                <h2>{{ $saludo }}, {{ \Illuminate\Support\Str::of($usuario->name)->explode(' ')->first() }}</h2>
                                <p>Este es el resumen de tu cuenta en {{ $ajuste->nombre }}.</p>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <a href="{{ route('web.productos') }}" class="btn btn-light"><i class="bi bi-bag"></i> Seguir comprando</a>
                            <a href="{{ route('web.recibos.index') }}" class="btn btn-outline-light"><i class="bi bi-receipt"></i> Mis recibos</a>
                            <a href="{{ route('web.pedidos.index') }}" class="btn btn-outline-light"><i class="bi bi-truck"></i> Seguir un pedido</a>
                            <a href="{{ route('web.configuracion') }}" class="btn btn-outline-light"><i class="bi bi-person-gear"></i> Mi perfil</a>
                        </div>
                    </div>

                    {{-- Pestañas: resumen y favoritos viven en el mismo panel --}}
                    <ul class="nav nav-tabs mb-4" id="panelTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-resumen" data-bs-toggle="tab" data-bs-target="#panel-resumen" type="button" role="tab" aria-controls="panel-resumen" aria-selected="true">Resumen</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-favoritos" data-bs-toggle="tab" data-bs-target="#panel-favoritos" type="button" role="tab" aria-controls="panel-favoritos" aria-selected="false">
                                Mis favoritos <span class="badge bg-secondary align-middle">{{ $resumen['favoritos'] }}</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                    <div class="tab-pane fade show active" id="panel-resumen" role="tabpanel" aria-labelledby="tab-resumen" tabindex="0">

                    {{-- Tarjetas --}}
                    <div class="row g-3 mb-4">
                        @foreach ([
                            ['bi-bag-check', 'Compras realizadas', $resumen['compras'], url('/mis-pedidos'), 'var(--ss-ok-bg)', 'var(--ss-ok-text)'],
                            ['bi-hourglass-split', 'Pedidos pendientes', $resumen['pendientes'], url('/mis-pedidos?estado=pendiente'), 'var(--ss-warn-bg)', 'var(--ss-warn-text)'],
                            ['bi-box-seam', 'Pedidos en proceso', $resumen['en_proceso'], url('/mis-pedidos?estado=proceso'), 'var(--ss-brand-tint)', 'var(--ss-brand-text)'],
                            ['bi-check2-circle', 'Pedidos entregados', $resumen['entregados'], url('/mis-pedidos?estado=entregado'), 'var(--ss-surface-2)', 'var(--ss-text)'],
                        ] as [$icono, $etiqueta, $valor, $enlace, $fondo, $color])
                            <div class="col-6 col-xl-3">
                                <a href="{{ $enlace }}" class="cl-card cl-stat">
                                    <span class="ico" style="background: {{ $fondo }}; color: {{ $color }}"><i class="bi {{ $icono }}"></i></span>
                                    <span><span class="num d-block">{{ $valor }}</span><span class="lbl">{{ $etiqueta }}</span></span>
                                </a>
                            </div>
                        @endforeach
                    </div>

                    <div class="row g-4 mb-4">
                        {{-- Indicador circular --}}
                        <div class="col-lg-5">
                            <div class="cl-card h-100">
                                <div class="cl-head"><h5>Tus pedidos</h5><a href="{{ url('/mis-pedidos') }}" class="small">Ver todos</a></div>
                                <div class="cl-body">
                                    @include('web._donut', [
                                        'segmentos' => [
                                            ['Pendientes', $estados['pendientes'], 'var(--ss-warn)'],
                                            ['En proceso', $estados['en_proceso'], 'var(--ss-brand)'],
                                            ['Entregados', $estados['entregados'], 'var(--ss-ok)'],
                                            ['Cancelados', $estados['cancelados'], 'var(--ss-danger)'],
                                        ],
                                        'centroEtiqueta' => 'pedidos',
                                    ])
                                    @if ($resumen['compras'] > 0)
                                        <p class="text-center text-muted small mt-3 mb-0">Has comprado por <strong>{{ $divisa }} {{ number_format($resumen['gastado'], 2, '.', ',') }}</strong> en total.</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Últimos pedidos --}}
                        <div class="col-lg-7">
                            <div class="cl-card h-100">
                                <div class="cl-head"><h5>Últimas compras</h5><a href="{{ url('/mis-pedidos') }}" class="small">Ver historial</a></div>
                                <div class="cl-body">
                                    @forelse ($recientes as $orden)
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-2">
                                            <div>
                                                <a href="{{ route('web.pedidos.show', $orden->id) }}" class="fw-semibold">Pedido #{{ $orden->id }}</a>
                                                <div class="small text-muted">{{ $orden->created_at->format('d/m/Y') }} · {{ $orden->divisa }} {{ number_format($orden->total, 2, '.', '') }}</div>
                                            </div>
                                            @php [$etPago, $clPago] = $orden->estadoPagoCliente(); @endphp
                                            <div class="text-end">
                                                <span class="badge {{ $clPago }}">{{ $etPago }}</span>
                                                @if ($orden->estado_pago === \App\Models\Orden::PAGO_COMPLETADO)<span class="badge {{ $orden->claseBadgeOrden() }}">{{ $orden->estado_orden }}</span>@endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="cl-vacio"><i class="bi bi-bag"></i>Aún no tienes compras.<br><a href="{{ route('web.productos') }}">Descubre los productos</a></div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        {{-- Recibos --}}
                        <div class="col-lg-6">
                            <div class="cl-card h-100">
                                <div class="cl-head"><h5>Últimos recibos</h5><a href="{{ route('web.recibos.index') }}" class="small">Buscar recibos</a></div>
                                <div class="cl-body">
                                    @forelse ($recibos as $recibo)
                                        <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                                            <div>
                                                <div class="fw-semibold">{{ $recibo->numero }}</div>
                                                <div class="small text-muted">{{ $recibo->emitido_at->format('d/m/Y') }} · {{ $recibo->divisa }} {{ number_format((float) $recibo->total, 2, '.', '') }}</div>
                                            </div>
                                            <div class="btn-group btn-group-sm">
                                                <a href="{{ route('web.recibos.show', $recibo->id) }}" target="_blank" class="btn btn-outline-dark" title="Ver"><i class="bi bi-eye"></i></a>
                                                <a href="{{ route('web.recibos.pdf', $recibo->id) }}" class="btn btn-outline-dark" title="Descargar PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="cl-vacio"><i class="bi bi-receipt"></i>Tus recibos aparecerán aquí cuando se confirme un pago.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        {{-- Notificaciones --}}
                        <div class="col-lg-6">
                            <div class="cl-card h-100">
                                <div class="cl-head"><h5>Notificaciones</h5><a href="{{ route('web.avisos.index') }}" class="small">Ver todas</a></div>
                                <div class="cl-body">
                                    @forelse ($avisos as $aviso)
                                        <a href="{{ route('web.avisos.abrir', $aviso->id) }}" class="cl-aviso {{ $aviso->leido_at ? '' : 'nuevo' }}">
                                            <span class="ico"><i class="bi {{ $aviso->icono() }}"></i></span>
                                            <span><strong class="d-block">{{ $aviso->titulo }}</strong><small>{{ $aviso->created_at->diffForHumans() }}</small></span>
                                        </a>
                                    @empty
                                        <div class="cl-vacio"><i class="bi bi-bell"></i>No tienes notificaciones.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    @if (! $usuario->whatsapp && ! $usuario->telefono)
                        <div class="alert alert-warning">
                            Agrega tu número de WhatsApp para recibir tus recibos y avisos de envío.
                            <a href="{{ route('web.configuracion') }}" class="alert-link">Completar ahora</a>
                        </div>
                    @endif

                    </div>{{-- /panel-resumen --}}

                    <div class="tab-pane fade" id="panel-favoritos" role="tabpanel" aria-labelledby="tab-favoritos" tabindex="0">
                        @include('web._favoritos_panel')
                    </div>
                    </div>{{-- /tab-content --}}
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        var pestanaFav = document.getElementById('tab-favoritos');
        var pestanaRes = document.getElementById('tab-resumen');
        if (!pestanaFav || !window.bootstrap) return;

        function marcarMenu(enFavoritos) {
            var dashboard = document.querySelector('.profile-menu a[href$="/dashboard"]');
            var fav = document.querySelector('.profile-menu a[data-ir-favoritos]');
            if (dashboard) dashboard.classList.toggle('active', !enFavoritos);
            if (fav) fav.classList.toggle('active', enFavoritos);
        }
        function abrirSegunHash() {
            var enFav = location.hash === '#favoritos';
            bootstrap.Tab.getOrCreateInstance(enFav ? pestanaFav : pestanaRes).show();
            marcarMenu(enFav);
        }
        pestanaFav.addEventListener('shown.bs.tab', function () { history.replaceState(null, '', '#favoritos'); marcarMenu(true); });
        pestanaRes.addEventListener('shown.bs.tab', function () { history.replaceState(null, '', location.pathname); marcarMenu(false); });
        document.addEventListener('click', function (e) {
            var enlace = e.target.closest('a[data-ir-favoritos]');
            if (enlace) { e.preventDefault(); bootstrap.Tab.getOrCreateInstance(pestanaFav).show(); }
        });
        window.addEventListener('hashchange', abrirSegunHash);
        abrirSegunHash();

        // Confirmar antes de quitar un favorito
        document.querySelectorAll('.form-quitar-favorito').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({
                    title: '¿Quitar de favoritos?', text: form.dataset.nombre, icon: 'question',
                    showCancelButton: true, confirmButtonText: 'Quitar', cancelButtonText: 'Cancelar',
                    confirmButtonColor: ssColor('danger'), cancelButtonColor: ssColor('dark')
                }).then(function (r) { if (r.isConfirmed) form.submit(); });
            });
        });
    })();
</script>
@endpush
