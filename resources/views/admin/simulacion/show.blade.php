@extends('layouts.admin')

@section('content')
    @php
        $divisa = $ajuste->divisa ?? '';
        $res = $corrida->resultados;
        $par = $corrida->parametros;
        $pols = $res['politicas'];
        $vista = $pols[$corrida->politica];
        $mi = fn ($m, $dec = 1) => number_format($m['media'], $dec) . ' ± ' . number_format($m['ic'], $dec);
        $dinero = fn ($m, $dec = 0) => $divisa . ' ' . number_format($m['media'], $dec) . ' ± ' . number_format($m['ic'], $dec);
        $dif = $res['diferencias']['rop_temprana'] ?? null;
        $filas = [
            ['Tasa de cumplimiento (%)', 'cumpl', 2, false],
            ['Unidades perdidas por faltante', 'perd', 1, false],
            ['Margen perdido por faltantes', 'perdida_mb', 0, true],
            ['Ingresos por ventas', 'ingreso', 0, true],
            ['Margen bruto', 'mb', 0, true],
            ['Compras realizadas (n.º)', 'ordenes', 1, false],
            ['Valor promedio del inventario', 'inv_v', 0, true],
            ['Contribución neta', 'neto', 0, true],
        ];
        $etiquetasCola = ['manual' => 'Manual', 'sistema' => 'Con sistema', 'sistema_vendedor' => 'Con sistema y un vendedor más'];
        $riesgo = $res['riesgo'];
    @endphp

    @include('admin.simulacion._banner')

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <a href="{{ route('admin.simulacion.index') }}" class="small"><i class="bi bi-arrow-left"></i> Volver a la simulación</a>
            <h1 class="mb-0">{{ $corrida->nombre }} <span class="badge bg-warning text-dark fs-6 align-middle">datos ficticios</span></h1>
            <p class="text-muted mb-0">
                {{ $corrida->created_at->format('d/m/Y H:i') }} · {{ $corrida->dias }} días desde mañana · {{ $corrida->replicas }} réplicas · semilla {{ $corrida->semilla }}
                · {{ count($corrida->productos) }} productos · demanda ×{{ $par['escala_demanda'] }} · reposición ×{{ $par['escala_reposicion'] }}
            </p>
        </div>
        <form method="POST" action="{{ route('admin.simulacion.destroy', $corrida->id) }}" onsubmit="return confirm('¿Eliminar esta simulación y sus datos ficticios?');">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Eliminar esta simulación</button>
        </form>
    </div>
    <hr>

    @php $sinReal = collect($corrida->productos)->where('demanda_origen', 'supuesta')->count(); @endphp
    @if ($sinReal > 0)
        <div class="alert alert-info small">{{ $sinReal }} de {{ count($corrida->productos) }} productos no tenían ventas reales: se les supuso una demanda según sus estrellas.</div>
    @endif

    {{-- KPIs de la política elegida (promedio de todas las réplicas) --}}
    <h5>Resultado esperado con «{{ $politicas[$corrida->politica] }}» <small class="text-muted">(promedio de {{ $corrida->replicas }} réplicas)</small></h5>
    <div class="row fila-igual">
        @foreach ([
            ['Ingresos por ventas', $divisa . ' ' . number_format($vista['ingreso']['media'], 0)],
            ['Contribución neta', $divisa . ' ' . number_format($vista['neto']['media'], 0)],
            ['Cumplimiento de la demanda', number_format($vista['cumpl']['media'], 1) . ' %'],
            ['Unidades perdidas por faltante', number_format($vista['perd']['media'], 0)],
        ] as [$t, $v])
            <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><h6 class="text-muted mb-1">{{ $t }}</h6><h4 class="mb-0">{{ $v }}</h4></div></div></div>
        @endforeach
    </div>

    {{-- Comparación de políticas --}}
    <div class="card">
        <div class="card-header"><h5 class="mb-0">Comparación de políticas de reposición</h5></div>
        <div class="card-body">
            <p class="small text-muted">Las tres políticas se probaron con exactamente la misma demanda y los mismos tiempos de entrega. Media ± intervalo de confianza del 95 %. La contribución neta es el margen bruto menos el costo de pedir y de mantener inventario.</p>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Medida</th>@foreach ($politicas as $clave => $texto)<th class="text-end {{ $clave === $corrida->politica ? 'table-primary' : '' }}">{{ $texto }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach ($filas as [$etq, $k, $dec, $esDinero])
                        <tr><td>{{ $etq }}</td>
                            @foreach ($politicas as $clave => $_)
                                <td class="text-end {{ $clave === $corrida->politica ? 'table-primary' : '' }}">{{ $esDinero ? $dinero($pols[$clave][$k], $dec) : $mi($pols[$clave][$k], $dec) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if ($dif)
                @php
                    $dCumpl = $dif['cumpl']['media']; $dNeto = $dif['neto']['media']; $dInv = $dif['inv_v']['media'];
                @endphp
                <div class="alert alert-light border mb-3">
                    <strong>Lectura rápida:</strong>
                    la alerta temprana cambia el cumplimiento en {{ $dCumpl >= 0 ? '+' : '' }}{{ number_format($dCumpl, 1) }} puntos y la contribución neta en {{ $divisa }} {{ number_format($dNeto, 0) }}
                    frente a reponer a mano, y el inventario promedio en {{ $divisa }} {{ number_format($dInv, 0) }}.
                    @if ($dInv > 0 && $dNeto > 0)
                        Por cada {{ $divisa }} 1 adicional inmovilizado en stock se obtienen unos {{ $divisa }} {{ number_format($dNeto / $dInv, 2) }} de contribución neta en {{ $corrida->dias }} días.
                    @endif
                </div>
            @endif

            <div class="row">
                <div class="col-md-6"><div style="height:260px"><canvas id="cCumpl"></canvas></div></div>
                <div class="col-md-6"><div style="height:260px"><canvas id="cNeto"></canvas></div></div>
            </div>
        </div>
    </div>

    {{-- Serie diaria de la corrida ficticia --}}
    <div class="card">
        <div class="card-header"><h5 class="mb-0">Un ejemplo día por día <small class="text-muted">(la réplica n.º 1 con «{{ $politicas[$corrida->politica] }}»)</small></h5></div>
        <div class="card-body">
            <p class="small text-muted">Los puntos grandes marcan los días con transmisión en vivo. Estos son los datos ficticios que aparecen en las tablas de abajo.</p>
            <div class="row">
                <div class="col-lg-8"><div style="height:280px"><canvas id="cDiaria"></canvas></div></div>
                <div class="col-lg-4"><div style="height:280px"><canvas id="cInventario"></canvas></div></div>
            </div>
            <div class="row mt-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small">Stock día por día de un producto</label>
                    <select id="selProducto" class="form-select form-select-sm">
                        @foreach ($corrida->productos as $p)
                            <option value="{{ $p['id'] }}">{{ $p['nombre'] }} ({{ $p['estrellas'] }}★)</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 mt-2"><div style="height:240px"><canvas id="cStock"></canvas></div></div>
            </div>
        </div>
    </div>

    {{-- Tablas de datos ficticios --}}
    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item"><a class="nav-link {{ $tab === 'ventas' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-ventas">Ventas ficticias</a></li>
                <li class="nav-item"><a class="nav-link {{ $tab === 'compras' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-compras">Compras ficticias</a></li>
                <li class="nav-item"><a class="nav-link {{ $tab === 'productos' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-productos">Por producto</a></li>
            </ul>
        </div>
        <div class="card-body tab-content">
            <div class="tab-pane fade {{ $tab === 'ventas' ? 'show active' : '' }}" id="tab-ventas">
                <form method="GET" class="row g-2 align-items-end mb-3">
                    <input type="hidden" name="tab" value="ventas">
                    <div class="col-md-4">
                        <label class="form-label small">Producto</label>
                        <select name="producto" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            @foreach ($corrida->productos as $p)
                                <option value="{{ $p['id'] }}" @selected((string) request('producto') === (string) $p['id'])>{{ $p['nombre'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="todos" value="1" id="chkTodos" @checked(request()->boolean('todos'))><label class="form-check-label small" for="chkTodos">Incluir días sin demanda</label></div></div>
                    <div class="col-md-4"><button class="btn btn-sm btn-primary">Filtrar</button></div>
                </form>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead><tr><th>Día</th><th>Fecha</th><th>Producto</th><th class="text-end">Demanda</th><th class="text-end">Vendidas</th><th class="text-end">Perdidas (sin stock)</th><th class="text-end">QR vencidas</th><th class="text-end">Stock final</th><th class="text-end">Ingreso</th></tr></thead>
                        <tbody>
                        @forelse ($ventas as $v)
                            <tr>
                                <td>{{ $v->dia }} @if (isset($diasVivo[$v->dia]))<span class="badge bg-danger">vivo</span>@endif</td>
                                <td>{{ \Carbon\Carbon::parse($v->fecha)->format('d/m/Y') }}</td>
                                <td>{{ $v->producto }}</td>
                                <td class="text-end">{{ $v->demanda }}</td>
                                <td class="text-end">{{ $v->vendidas }}</td>
                                <td class="text-end {{ $v->perdidas > 0 ? 'text-danger fw-semibold' : '' }}">{{ $v->perdidas }}</td>
                                <td class="text-end">{{ $v->qr_vencidas }}</td>
                                <td class="text-end {{ $v->stock_final <= 0 ? 'text-danger' : '' }}">{{ $v->stock_final }}</td>
                                <td class="text-end">{{ $divisa }} {{ number_format($v->ingreso, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-3">Sin datos con ese filtro.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $ventas->links() }}
            </div>

            <div class="tab-pane fade {{ $tab === 'compras' ? 'show active' : '' }}" id="tab-compras">
                <p class="small text-muted">Reposiciones que la política «{{ $politicas[$corrida->politica] }}» pidió en este ejemplo. Una compra que llega después del último día simulado queda en camino.</p>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead><tr><th>Producto</th><th>Pedida el</th><th>Llega el</th><th class="text-end">Días de espera</th><th class="text-end">Cantidad</th><th class="text-end">Costo</th></tr></thead>
                        <tbody>
                        @forelse ($compras as $c)
                            <tr>
                                <td>{{ $c->producto }}</td>
                                <td>{{ \Carbon\Carbon::parse($c->fecha_pedido)->format('d/m/Y') }} <span class="text-muted small">(día {{ $c->dia_pedido }})</span></td>
                                <td>{{ \Carbon\Carbon::parse($c->fecha_llegada)->format('d/m/Y') }} @if ($c->dia_llegada > $corrida->dias)<span class="badge bg-secondary">en camino</span>@endif</td>
                                <td class="text-end">{{ $c->dia_llegada - $c->dia_pedido }}</td>
                                <td class="text-end">{{ $c->cantidad }}</td>
                                <td class="text-end">{{ $divisa }} {{ number_format($c->costo_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Esta política no pidió compras en el período.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $compras->links() }}
            </div>

            <div class="tab-pane fade {{ $tab === 'productos' ? 'show active' : '' }}" id="tab-productos">
                <p class="small text-muted">Cumplimiento promedio por producto (% de la demanda atendida) y los datos con que se simuló cada uno.</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Producto</th><th class="text-end">★</th><th class="text-end">Stock inicial</th><th class="text-end">Venta diaria</th><th class="text-end">Reposición (días)</th><th>Demanda</th>@foreach ($politicas as $texto)<th class="text-end">{{ \Illuminate\Support\Str::before($texto, ' (') }}</th>@endforeach</tr></thead>
                        <tbody>
                        @foreach ($corrida->productos as $i => $p)
                            <tr>
                                <td>{{ $p['nombre'] }}</td>
                                <td class="text-end">{{ $p['estrellas'] }}</td>
                                <td class="text-end">{{ $p['stock0'] }}</td>
                                <td class="text-end">{{ number_format($p['lam'] * \App\Support\Simulacion\MotorSimulacion::multiplicadorMedio($par), 2) }}</td>
                                <td class="text-end">{{ $p['dias_rep'] }}</td>
                                <td><span class="badge {{ $p['demanda_origen'] === 'real' ? 'bg-success' : 'bg-secondary' }}">{{ $p['demanda_origen'] }}</span></td>
                                @foreach ($politicas as $clave => $_)
                                    <td class="text-end">{{ number_format($res['por_producto'][$clave][$i]['cumpl'], 1) }} %</td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Atención tras el vivo --}}
    <div class="card">
        <div class="card-header"><h5 class="mb-0">Atención de pedidos después de una transmisión</h5></div>
        <div class="card-body">
            <p class="small text-muted">
                Pedidos por hora tras cerrar el vivo: {{ implode(' · ', array_map(fn ($x) => rtrim(rtrim(number_format($x, 1), '0'), '.'), $res['perfil_cola'])) }}
                (≈ {{ number_format($res['cola']['manual']['pedidos'], 1) }} pedidos por transmisión). Media ± IC 95 %.
            </p>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Configuración</th><th class="text-end">Espera media (min)</th><th class="text-end">% que espera más de 10 min</th><th class="text-end">Espera máxima (min)</th><th class="text-end">Tiempo en despejar la cola (min)</th><th class="text-end">Utilización</th></tr></thead>
                    <tbody>
                    @foreach ($res['cola'] as $clave => $c)
                        <tr>
                            <td>{{ $etiquetasCola[$clave] ?? $clave }} <span class="text-muted small">({{ $c['atendedores'] }} atendedor{{ $c['atendedores'] > 1 ? 'es' : '' }}, {{ rtrim(rtrim(number_format($c['servicio_min'], 1), '0'), '.') }} min c/u)</span></td>
                            <td class="text-end">{{ $mi($c['espera_media'], 2) }}</td>
                            <td class="text-end">{{ $mi($c['p_mas10'], 1) }}</td>
                            <td class="text-end">{{ $mi($c['espera_max'], 1) }}</td>
                            <td class="text-end">{{ $mi($c['despeje'], 1) }}</td>
                            <td class="text-end">{{ number_format(100 * $c['util']['media'], 0) }} %</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Riesgo de la inversión --}}
    <div class="card">
        <div class="card-header"><h5 class="mb-0">¿Cuánto tarda en recuperarse la inversión?</h5></div>
        <div class="card-body">
            <p class="small text-muted">
                Inversión entre {{ implode(' · ', array_map(fn ($x) => number_format($x, 0), $res['riesgo_parametros']['inversion'])) }} y beneficio mensual entre
                {{ implode(' · ', array_map(fn ($x) => number_format($x, 0), $res['riesgo_parametros']['beneficio'])) }} (mínimo · más probable · máximo), {{ number_format($riesgo['iteraciones']) }} combinaciones posibles.
            </p>
            <div class="row fila-igual">
                @foreach ([
                    ['Mediana', number_format($riesgo['mediana'], 1) . ' meses'],
                    ['Rango habitual (P10–P90)', number_format($riesgo['p10'], 1) . ' – ' . number_format($riesgo['p90'], 1) . ' meses'],
                    ['Se recupera en 6 meses', number_format(100 * $riesgo['p_6m'], 0) . ' %'],
                    ['Se recupera en 12 meses', number_format(100 * $riesgo['p_12m'], 0) . ' %'],
                ] as [$t, $v])
                    <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><h6 class="text-muted mb-1">{{ $t }}</h6><h5 class="mb-0">{{ $v }}</h5></div></div></div>
                @endforeach
            </div>
            <div style="height:240px"><canvas id="cRiesgo"></canvas></div>
        </div>
    </div>

    <div class="alert alert-secondary small">
        <strong>Cómo leer estos resultados.</strong> Son escenarios posibles, no predicciones: la demanda, los tiempos de entrega y los pagos QR son aleatorios y varios parámetros son supuestos razonados
        (se pueden ajustar en el formulario). Mientras el sistema acumule ventas reales, la simulación las usa como ritmo de venta de cada producto y se vuelve más fiel.
        Comprobación interna: el balance de unidades cuadra con un error máximo de {{ number_format($res['verificacion']['balance_unidades_max_error'], 0) }}.
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        const URL_DATOS = @json(route('admin.simulacion.datos', $corrida->id));
        const DIVISA = @json($divisa);
        const POLITICAS = @json(array_map(fn ($t) => \Illuminate\Support\Str::before($t, ' ('), $politicas));
        const RESUMEN = @json(collect($pols)->map(fn ($p) => ['cumpl' => $p['cumpl'], 'neto' => $p['neto']]));
        const HISTOGRAMA = @json($riesgo['histograma']);
        const $ = id => document.getElementById(id);
        const PALETA = ['#435ebe', '#dc3545', '#198754', '#fd7e14', '#6f42c1', '#20c997', '#0dcaf0', '#6c757d'];
        const color = i => (typeof ssColor === 'function' ? (ssColor('chart-' + (i + 1)) || PALETA[i]) : PALETA[i]);

        function grafico(id, config) {
            const previo = Chart.getChart(id);
            if (previo) previo.destroy();
            config.options = Object.assign({responsive: true, maintainAspectRatio: false}, config.options || {});
            return new Chart($(id), config);
        }

        // --- comparación de políticas (con barras de error simples vía anotación en la etiqueta) ---
        const claves = Object.keys(POLITICAS);
        const barra = (id, clave, titulo, decimales) => grafico(id, {
            type: 'bar',
            data: {labels: claves.map(k => POLITICAS[k]), datasets: [{label: titulo, data: claves.map(k => RESUMEN[k][clave].media), backgroundColor: claves.map((k, i) => color(i))}]},
            options: {plugins: {legend: {display: false}, title: {display: true, text: titulo},
                tooltip: {callbacks: {label: c => ' ' + Number(c.parsed.y).toLocaleString('es-BO', {maximumFractionDigits: decimales}) + ' ± ' + Number(RESUMEN[claves[c.dataIndex]][clave].ic).toLocaleString('es-BO', {maximumFractionDigits: decimales})}}},
                scales: {y: {beginAtZero: false}}},
        });
        barra('cCumpl', 'cumpl', 'Tasa de cumplimiento (%)', 2);
        barra('cNeto', 'neto', 'Contribución neta (' + DIVISA + ')', 0);

        // --- histograma del período de recuperación ---
        grafico('cRiesgo', {
            type: 'bar',
            data: {labels: HISTOGRAMA.map((_, i) => i === 24 ? '24+' : i + '–' + (i + 1)), datasets: [{label: 'Combinaciones', data: HISTOGRAMA, backgroundColor: color(0)}]},
            options: {plugins: {legend: {display: false}, title: {display: true, text: 'Meses para recuperar la inversión'}}},
        });

        // --- serie diaria ---
        async function cargarSerie() {
            const r = await fetch(URL_DATOS, {headers: {'Accept': 'application/json'}});
            const d = await r.json();
            const etq = d.dias.map(x => 'Día ' + x.dia);
            const vivo = d.dias.map(x => !!Number(x.vivo));
            grafico('cDiaria', {
                data: {labels: etq, datasets: [
                    {type: 'bar', label: 'Vendidas', data: d.dias.map(x => x.vendidas), backgroundColor: color(2), stack: 'u'},
                    {type: 'bar', label: 'Perdidas (sin stock)', data: d.dias.map(x => x.perdidas), backgroundColor: color(1), stack: 'u'},
                    {type: 'line', label: 'Demanda', data: d.dias.map(x => x.demanda), borderColor: color(0), backgroundColor: color(0), tension: .2, borderWidth: 1.5,
                        pointRadius: vivo.map(v => v ? 4 : 0), pointBackgroundColor: vivo.map(v => v ? color(3) : color(0))},
                ]},
                options: {plugins: {title: {display: true, text: 'Unidades por día'}}, scales: {x: {ticks: {maxTicksLimit: 12}}}},
            });
            grafico('cInventario', {
                type: 'line',
                data: {labels: etq, datasets: [{label: 'Valor del inventario (' + DIVISA + ')', data: d.dias.map(x => Number(x.valor_inventario)), borderColor: color(4), backgroundColor: color(4), pointRadius: 0, tension: .2}]},
                options: {plugins: {legend: {display: false}, title: {display: true, text: 'Valor del inventario (' + DIVISA + ')'}}, scales: {x: {ticks: {maxTicksLimit: 6}}}},
            });
        }

        async function cargarStock() {
            const id = $('selProducto').value;
            const r = await fetch(URL_DATOS + '?producto=' + encodeURIComponent(id), {headers: {'Accept': 'application/json'}});
            const d = await r.json();
            grafico('cStock', {
                data: {labels: d.stock.map(x => 'Día ' + x.dia), datasets: [
                    {type: 'line', label: 'Stock al cierre', data: d.stock.map(x => x.stock_final), borderColor: color(0), backgroundColor: color(0), pointRadius: 0, stepped: true, yAxisID: 'y'},
                    {type: 'bar', label: 'Vendidas', data: d.stock.map(x => x.vendidas), backgroundColor: color(2), yAxisID: 'y'},
                    {type: 'bar', label: 'Perdidas', data: d.stock.map(x => x.perdidas), backgroundColor: color(1), yAxisID: 'y'},
                ]},
                options: {plugins: {title: {display: true, text: 'Stock y ventas del producto elegido'}}, scales: {x: {ticks: {maxTicksLimit: 12}}}},
            });
        }

        $('selProducto').addEventListener('change', cargarStock);
        cargarSerie();
        cargarStock();
    </script>
@endpush
