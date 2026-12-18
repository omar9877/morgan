@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp

    <div class="row">
        <div class="col-12 col-md-6 order-md-1 order-last">
            <h2>Bienvenido, {{ Auth::user()->name }}</h2>
        </div>
        <div class="col-12 col-md-6 order-md-2 order-first">
            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">Rol</li>
                    <li class="breadcrumb-item active" aria-current="page">{{ Auth::user()->roles->pluck('name')->implode(', ') }}</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- Indicadores del negocio --}}
    <div class="row mt-3 fila-igual">
        @foreach ([
            ['Ventas de hoy', $d . ' ' . number_format($kpis['ventas_hoy'], 2), $kpis['pedidos_hoy'] . ' pedido(s) pagados', 'bi-cash-stack', 'text-success'],
            ['Ventas del mes', $d . ' ' . number_format($kpis['ventas_mes'], 2), 'Netas de devoluciones', 'bi-graph-up','mb-0'],
            ['Beneficio neto del mes', $d . ' ' . number_format($kpis['beneficio_mes'], 2), 'Margen: ' . $kpis['margen_mes'] . ' %', 'bi-piggy-bank', $kpis['beneficio_mes'] >= 0 ? 'text-success' : 'text-danger'],
            ['Saldo disponible', $d . ' ' . number_format($kpis['saldo'], 2), 'Suma de tus cuentas', 'bi-wallet2', 'mb-0'],
        ] as [$titulo, $valor, $nota, $icono, $clase])
            <div class="col-6 col-lg-3 kpi-fijo">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div class="min-w-0" style="min-width:0">
                                <h6 class="text-muted mb-1" title="{{ $titulo }}">{{ $titulo }}</h6>
                                <h4 class="mb-0 {{ $clase }}">{{ $valor }}</h4>
                                <small class="text-muted">{{ $nota }}</small>
                            </div>
                            <i class="bi {{ $icono }} fs-2 {{ $clase }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-6 col-lg-4">
            <a href="{{ url('/admin/pedidos?estado=PENDIENTE') }}" class="text-decoration-none">
                <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
                    <div><h6 class="text-muted mb-1">Pagos por verificar</h6><h3 class="mb-0 {{ $kpis['por_verificar'] ? 'text-warning' : '' }}">{{ $kpis['por_verificar'] }}</h3></div>
                    <i class="bi bi-hourglass-split fs-2"></i>
                </div></div>
            </a>
        </div>
        <div class="col-6 col-lg-4">
            <a href="{{ url('/admin/inventario?estado=agotado') }}" class="text-decoration-none">
                <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
                    <div><h6 class="text-muted mb-1">Productos agotados</h6><h3 class="mb-0 {{ $kpis['agotados'] ? 'text-danger' : '' }}">{{ $kpis['agotados'] }}</h3></div>
                    <i class="bi bi-x-octagon fs-2"></i>
                </div></div>
            </a>
        </div>
        <div class="col-12 col-lg-4">
            <a href="{{ url('/admin/inventario?estado=bajo') }}" class="text-decoration-none">
                <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
                    <div><h6 class="text-muted mb-1">Por reponer</h6><h3 class="mb-0 {{ $kpis['por_reponer'] ? 'text-warning' : '' }}">{{ $kpis['por_reponer'] }}</h3></div>
                    <i class="bi bi-exclamation-triangle fs-2"></i>
                </div></div>
            </a>
        </div>
    </div>

    {{-- Descuentos activos y dónde están los clientes --}}
    @if ($ofertas || $geografia)
    <div class="row">
        @if ($ofertas)
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Descuentos y cupones</h4>
                    <a href="{{ route('admin.promociones.index') }}" class="small">Administrar</a>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ([['Promociones vigentes', $ofertas['promociones']], ['Productos en oferta', $ofertas['productos']], ['Cupones activos', $ofertas['cupones']], ['Usos de cupones', $ofertas['usos']]] as [$et, $n])
                            <div class="col-6"><h4 class="mb-0">{{ $n }}</h4><small class="text-muted">{{ $et }}</small></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endif
        @if ($geografia)
        <div class="{{ $ofertas ? 'col-lg-7' : 'col-12' }}">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Dónde están tus clientes <small class="text-muted fw-normal">(últimos 30 días)</small></h4>
                    <a href="{{ route('admin.geografia.index') }}" class="small">Ver geografía completa</a>
                </div>
                <div class="card-body">
                    @forelse (collect($geografia['departamentos'])->filter(fn ($f) => $f['ingresos'] > 0 || $f['visitas'] > 0) as $f)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1"><strong>{{ $f['nombre'] }}</strong><span>{{ $f['visitas'] }} visitas · {{ $f['pedidos'] }} pedidos · {{ $d . ' ' . number_format($f['ingresos'], 2) }}</span></div>
                            <div class="barra-ranking"><span style="width: {{ max(3, round($f['ingresos'] / $geografia['maximo'] * 100)) }}%"></span></div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Todavía no hay visitas ni compras con ubicación. Aparecerán cuando los clientes elijan su departamento o país.</p>
                    @endforelse
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    <div class="row">
        {{-- Alertas --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Alertas</h4>
                    @can('alertas.ver')<a href="{{ route('admin.alertas.index') }}" class="small">Ver todas</a>@endcan
                </div>
                <div class="card-body">
                    @forelse ($alertas as $alerta)
                        <div class="d-flex align-items-start mb-3">
                            <span class="badge {{ $alerta->claseBadge() }} me-2 mt-1"><i class="bi {{ $alerta->icono() }}"></i></span>
                            <div>
                                <div class="fw-semibold">{{ $alerta->titulo }}</div>
                                <div class="small text-muted">{{ $alerta->mensaje }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Sin alertas por ahora. Todo en orden.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Más vendidos --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h4 class="mb-0">Lo más vendido (90 días)</h4></div>
                <div class="card-body">
                    @forelse ($masVendidos as $p)
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>{{ $p->nombre }}
                                @if ($p->estrellas)<span class="text-warning ms-1">{{ str_repeat('★', $p->estrellas) }}</span>@endif
                            </span>
                            <strong>{{ $p->vendidas_90d }} u.</strong>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Todavía no hay ventas pagadas en los últimos 90 días.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @can('estadisticas.ver')
        <div class="row fila-igual">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Ventas y beneficio (últimos 30 días)</h4>
                        <a href="{{ route('admin.estadisticas.index') }}" class="small">Más estadísticas</a>
                    </div>
                    <div class="card-body"><div class="grafico-fijo"><canvas id="graficoVentas"></canvas></div></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">Productos más vendidos</h4></div>
                    <div class="card-body"><div class="grafico-fijo"><canvas id="graficoTop"></canvas></div></div>
                </div>
            </div>
        </div>
    @endcan

    @can('pedidos.gestionar')
        @php
            $estadosPedido = [
                ['Pendientes de pago', $pedidosEstado['pendientes'], 'var(--ss-warn)', url('/admin/pedidos?estado=PENDIENTE')],
                ['En preparación', $pedidosEstado['preparacion'], 'var(--ss-accent)', url('/admin/pedidos?estado=COMPLETED')],
                ['Enviados', $pedidosEstado['enviados'], 'var(--ss-info)', url('/admin/pedidos?estado=COMPLETED')],
                ['Entregados', $pedidosEstado['entregados'], 'var(--ss-ok)', url('/admin/pedidos?estado=COMPLETED')],
                ['Cancelados', $pedidosEstado['cancelados'], 'var(--ss-danger)', url('/admin/pedidos?estado=RECHAZADO')],
            ];
            $sumaEstados = collect($estadosPedido)->sum(fn ($e) => $e[1]);
            $tramos = [];
            $acum = 0;
            foreach ($estadosPedido as [$et, $n, $col]) {
                if ($n > 0) { $ini = $acum / $sumaEstados * 360; $acum += $n; $tramos[] = "{$col} {$ini}deg " . ($acum / $sumaEstados * 360) . 'deg'; }
            }
            $fondoPedidos = $sumaEstados > 0 ? 'conic-gradient(' . implode(', ', $tramos) . ')' : 'conic-gradient(var(--ss-surface-2) 0 360deg)';
        @endphp
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Pedidos de la tienda en línea</h4>
                        <a href="{{ route('admin.pedidos.index') }}" class="small">Ver pedidos</a>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-center gap-4">
                            <div style="position:relative;width:170px;height:170px;border-radius:50%;background:{{ $fondoPedidos }};flex:none" role="img" aria-label="Pedidos por estado">
                                <div style="position:absolute;inset:24%;border-radius:50%;background:var(--ss-surface);display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1.1">
                                    <strong style="font-size:1.8rem">{{ $pedidosEstado['recibidos'] }}</strong><span class="small text-muted">recibidos</span>
                                </div>
                            </div>
                            <div class="row g-3 flex-grow-1" style="max-width:640px">
                                @foreach ($estadosPedido as [$etiqueta, $n, $color, $enlace])
                                    <div class="col-6 col-md-4">
                                        <a href="{{ $enlace }}" class="text-decoration-none d-flex align-items-center gap-2">
                                            <span style="width:12px;height:12px;border-radius:3px;background:{{ $color }};flex:none"></span>
                                            <span><span class="fs-5 fw-bold text-body">{{ $n }}</span><br><small class="text-muted">{{ $etiqueta }}</small></span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endcan

    {{-- Accesos del sistema --}}
    <div class="row">
        @foreach ([['Roles', $total_roles, 'bi-shield-check', '/admin/roles'], ['Usuarios', $total_usuarios, 'bi-person-add', '/admin/usuarios'], ['Categorías', $total_categorias, 'bi-tags', '/admin/categorias'], ['Productos', $total_productos, 'bi-box-seam', '/admin/productos']] as [$etiqueta, $total, $icono, $ruta])
            <div class="col-6 col-lg-3">
                <a href="{{ url($ruta) }}" class="text-decoration-none">
                    <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
                        <div><h6 class="text-muted mb-1">{{ $etiqueta }}</h6><h4 class="mb-0">{{ $total }}</h4></div>
                        <i class="bi {{ $icono }} fs-3"></i>
                    </div></div>
                </a>
            </div>
        @endforeach
    </div>
@endsection

@can('estadisticas.ver')
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            Chart.defaults.font.family = '"Figtree", system-ui, sans-serif';
            Chart.defaults.color = ssColor('text-soft');
            // Tamaño fijo: el alto lo da la caja .grafico-fijo (no el ancho), sin animaciones de tamaño
            Chart.defaults.maintainAspectRatio = false;
            Chart.defaults.animation = false;
            Chart.defaults.resizeDelay = 120;
            fetch(@json(route('admin.estadisticas.datos')) + '?agrupar=dia', {headers: {'Accept': 'application/json'}})
                .then(r => r.json())
                .then(d => {
                    new Chart(document.getElementById('graficoVentas'), {
                        type: 'line',
                        data: {
                            labels: d.etiquetas,
                            datasets: [
                                {label: 'Ventas netas', data: d.ventas.netas, borderColor: ssColor('chart-1'), backgroundColor: ssAlpha('chart-1', .16), fill: true, tension: .3},
                                {label: 'Beneficio neto', data: d.finanzas.beneficio, borderColor: ssColor('chart-3'), tension: .3}
                            ]
                        },
                        options: {responsive: true, interaction: {mode: 'index', intersect: false}}
                    });
                    const top = d.productos.mas_vendidos.slice(0, 5);
                    new Chart(document.getElementById('graficoTop'), {
                        type: 'bar',
                        data: {labels: top.map(p => p.nombre), datasets: [{label: 'Unidades', data: top.map(p => p.unidades), backgroundColor: ssColor('chart-1')}]},
                        options: {indexAxis: 'y', plugins: {legend: {display: false}}}
                    });
                });
        </script>
    @endpush
@endcan
