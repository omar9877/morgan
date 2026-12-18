@extends('layouts.admin')

@section('titulo', 'Geografía de clientes')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-0">Geografía de clientes</h2>
            <p class="text-muted mb-0">De dónde nos visitan, desde dónde compran y a dónde enviamos. Sirve para decidir dónde abrir nuevas sucursales.</p>
        </div>
        <ul class="nav nav-pills">
            <li class="nav-item"><a class="nav-link" href="{{ route('admin.estadisticas.index') }}"><i class="bi bi-graph-up-arrow"></i> Estadísticas</a></li>
            <li class="nav-item"><a class="nav-link active" href="{{ route('admin.geografia.index') }}"><i class="bi bi-geo-alt"></i> Geografía</a></li>
        </ul>
    </div>

    {{-- Filtros --}}
    <div class="card">
        <div class="card-body">
            <form id="filtros" class="row g-3 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label" for="desde">Desde</label>
                    <input type="date" id="desde" name="desde" class="form-control" value="{{ now()->subDays(29)->toDateString() }}" max="{{ now()->toDateString() }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="hasta">Hasta</label>
                    <input type="date" id="hasta" name="hasta" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="origen">Tipo de venta</label>
                    <select id="origen" name="origen" class="form-select">
                        <option value="todos">Web y mostrador</option>
                        <option value="web">Solo tienda en línea</option>
                        <option value="mostrador">Solo mostrador</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="pais">País</label>
                    <select id="pais" name="pais" class="form-select">
                        <option value="">Todos los países</option>
                        @foreach (\App\Support\Ubicaciones::paises() as $codigo => $p)
                            @continue($codigo === 'OT')
                            <option value="{{ $codigo }}">{{ $p['nombre'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="departamento">Departamento de Bolivia</label>
                    <select id="departamento" name="departamento" class="form-select">
                        <option value="">Todos los departamentos</option>
                        @foreach (\App\Support\Ubicaciones::departamentos() as $dep => $capital)
                            <option value="{{ $dep }}">{{ $dep }} ({{ $capital }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    @foreach ([7 => 'Últimos 7 días', 30 => 'Últimos 30 días', 90 => 'Últimos 90 días', 365 => 'Último año'] as $dias => $et)
                        <button type="button" class="btn btn-sm btn-outline-primary" data-rango="{{ $dias }}">{{ $et }}</button>
                    @endforeach
                    <button type="button" class="btn btn-sm btn-link ms-auto" id="limpiar"><i class="bi bi-x-circle"></i> Limpiar filtros</button>
                </div>
            </form>
        </div>
    </div>

    <div id="estado" class="text-muted small mb-2" role="status">Cargando datos...</div>

    {{-- Indicadores --}}
    <div class="row fila-igual" id="kpis">
        @foreach ([['visitas', 'Visitas', 'bi-eye', ''], ['pedidos', 'Compras (pedidos)', 'bi-bag-check', 'terracota'], ['ingresos', 'Ingresos', 'bi-cash-stack', 'verde'], ['unidades', 'Unidades vendidas', 'bi-box-seam', 'arena'], ['conversion', 'Visitas que compran', 'bi-percent', ''], ['clientes', 'Clientes registrados', 'bi-people', 'terracota']] as [$clave, $et, $ic, $tn])
            <div class="col-6 col-lg-2 kpi-fijo">
                <div class="card tarjeta-kpi"><div class="card-body kpi flex-column align-items-start">
                    <span class="icono {{ $tn }}"><i class="bi {{ $ic }}"></i></span>
                    <div><div class="etiqueta">{{ $et }}</div><div class="valor" data-kpi="{{ $clave }}">–</div></div>
                </div></div>
            </div>
        @endforeach
    </div>

    {{-- Preguntas clave --}}
    <div class="row fila-igual">
        @foreach ([['depto_visitas', '¿De qué departamento recibimos más visitas?', 'bi-eye'], ['depto_compras', '¿De qué departamento vienen más compras?', 'bi-bag-heart'], ['pais_pedidos', '¿Qué país nos hace más pedidos?', 'bi-globe-americas'], ['depto_demanda', '¿Dónde hay más demanda de productos?', 'bi-fire']] as [$clave, $pregunta, $ic])
            <div class="col-md-6 col-xl-3">
                <div class="card"><div class="card-body pregunta-clave">
                    <div class="small text-muted"><i class="bi {{ $ic }}"></i> {{ $pregunta }}</div>
                    <div class="h4 mb-0 mt-1" data-clave="{{ $clave }}">–</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="row fila-igual">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h4>Visitas y compras por departamento de Bolivia</h4></div>
                <div class="card-body"><div style="position:relative;height:340px"><canvas id="gDeptos"></canvas></div></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h4>Pedidos por país</h4></div>
                <div class="card-body"><div style="position:relative;height:340px"><canvas id="gPaises"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row fila-igual">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h4>Evolución de visitas y compras</h4></div>
                <div class="card-body"><div style="position:relative;height:300px"><canvas id="gSerie"></canvas></div></div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h4>Destinos de envío más frecuentes</h4></div>
                <div class="card-body"><div style="position:relative;height:300px"><canvas id="gDestinos"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row fila-igual">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h4>Detalle por departamento</h4></div>
                <div class="table-responsive tabla-fija">
                    <table class="table table-hover align-middle" id="tDeptos">
                        <thead><tr><th>Departamento</th><th class="text-end">Visitas</th><th class="text-end">Clientes</th><th class="text-end">Pedidos</th><th class="text-end">Unid.</th><th class="text-end">Ingresos</th><th>Peso</th><th class="text-end">Conv.</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h4><i class="bi bi-building-add" style="color:var(--c-terracota)"></i> Dónde evaluar una sucursal</h4></div>
                <div class="card-body" id="sucursales"></div>
                <div class="card-footer small text-muted">Puntaje 0-100: 40 % ingresos, 25 % pedidos, 20 % visitas y 15 % clientes, comparados con el departamento que más tiene. Es una guía: decide con costos y logística.</div>
            </div>
        </div>
    </div>

    <div class="row fila-igual">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h4>Países</h4></div>
                <div class="table-responsive tabla-fija">
                    <table class="table table-hover align-middle" id="tPaises">
                        <thead><tr><th>País</th><th class="text-end">Visitas</th><th class="text-end">Pedidos</th><th class="text-end">Unid.</th><th class="text-end">Ingresos</th><th class="text-end">Conv.</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h4>Productos más pedidos en este lugar</h4></div>
                <div class="table-responsive tabla-fija">
                    <table class="table table-hover align-middle" id="tProductos">
                        <thead><tr><th>Producto</th><th class="text-end">Unidades</th><th class="text-end">Ingresos</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <p class="small text-muted" id="nota"></p>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var DIVISA = @json($d);
            var URL = @json(route('admin.geografia.datos'));
            var formulario = document.getElementById('filtros');
            var graficos = {};
            var AZUL = ssColor('chart-1'), TERRACOTA = ssColor('chart-2'), ARENA = ssColor('chart-3'), AZUL_CLARO = ssColor('chart-6');
            var PALETA = [AZUL, TERRACOTA, ARENA, AZUL_CLARO, ssColor('chart-4'), ssColor('chart-5'), ssColor('chart-7'), ssColor('chart-8')];
            Chart.defaults.font.family = '"Figtree", system-ui, sans-serif';

            function n(v) { return Number(v || 0).toLocaleString('es-BO'); }
            function dinero(v) { return DIVISA + ' ' + Number(v || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
            function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; }

            function grafico(id, config) {
                if (graficos[id]) { graficos[id].destroy(); }
                graficos[id] = new Chart(document.getElementById(id), config);
            }

            function cargar() {
                var params = new URLSearchParams(new FormData(formulario));
                document.getElementById('estado').textContent = 'Cargando datos...';
                fetch(URL + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { if (!r.ok) { throw new Error('Error ' + r.status); } return r.json(); })
                    .then(pintar)
                    .catch(function (e) { document.getElementById('estado').textContent = 'No se pudieron cargar los datos (' + e.message + ').'; });
            }

            function pintar(d) {
                var k = d.kpis;
                document.getElementById('estado').textContent = 'Del ' + d.rango.desde + ' al ' + d.rango.hasta + '.';
                document.querySelector('[data-kpi="visitas"]').textContent = n(k.visitas);
                document.querySelector('[data-kpi="pedidos"]').textContent = n(k.pedidos);
                document.querySelector('[data-kpi="ingresos"]').textContent = dinero(k.ingresos);
                document.querySelector('[data-kpi="unidades"]').textContent = n(k.unidades);
                document.querySelector('[data-kpi="conversion"]').textContent = k.conversion == null ? '–' : k.conversion + ' %';
                document.querySelector('[data-kpi="clientes"]').textContent = n(k.clientes);
                ['depto_visitas', 'depto_compras', 'pais_pedidos', 'depto_demanda'].forEach(function (c) {
                    document.querySelector('[data-clave="' + c + '"]').textContent = k[c] || 'Sin datos todavía';
                });

                var deptos = d.departamentos;
                grafico('gDeptos', {
                    type: 'bar',
                    data: { labels: deptos.map(function (f) { return f.nombre; }), datasets: [
                        { label: 'Visitas', data: deptos.map(function (f) { return f.visitas; }), backgroundColor: AZUL, borderRadius: 6 },
                        { label: 'Pedidos', data: deptos.map(function (f) { return f.pedidos; }), backgroundColor: TERRACOTA, borderRadius: 6 }
                    ] },
                    options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
                });

                var paises = d.paises.filter(function (p) { return p.pedidos > 0 || p.visitas > 0; });
                grafico('gPaises', {
                    type: 'doughnut',
                    data: { labels: paises.map(function (p) { return p.nombre; }), datasets: [{ data: paises.map(function (p) { return p.pedidos || p.visitas; }), backgroundColor: PALETA, borderWidth: 2, borderColor: ssColor('surface') }] },
                    options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
                });

                grafico('gSerie', {
                    type: 'line',
                    data: { labels: d.serie.etiquetas, datasets: [
                        { label: 'Visitas', data: d.serie.visitas, borderColor: AZUL, backgroundColor: ssAlpha('chart-1', .14), fill: true, tension: .3, pointRadius: 0 },
                        { label: 'Pedidos', data: d.serie.pedidos, borderColor: TERRACOTA, tension: .3, pointRadius: 0 }
                    ] },
                    options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { ticks: { maxTicksLimit: 8 } } } }
                });

                grafico('gDestinos', {
                    type: 'bar',
                    data: { labels: d.destinos.map(function (f) { return f.nombre; }), datasets: [{ label: 'Pedidos', data: d.destinos.map(function (f) { return f.pedidos; }), backgroundColor: TERRACOTA, borderRadius: 6 }] },
                    options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
                });

                var maxIng = Math.max.apply(null, deptos.map(function (f) { return f.ingresos; }).concat([1]));
                document.querySelector('#tDeptos tbody').innerHTML = deptos.map(function (f) {
                    return '<tr><td><strong>' + esc(f.nombre) + '</strong><div class="small text-muted">' + esc(f.capital || '') + '</div></td>' +
                        '<td class="text-end">' + n(f.visitas) + '</td><td class="text-end">' + n(f.clientes) + '</td><td class="text-end">' + n(f.pedidos) + '</td><td class="text-end">' + n(f.unidades) + '</td>' +
                        '<td class="text-end">' + dinero(f.ingresos) + '</td><td style="min-width:90px"><div class="barra-ranking terracota"><span style="width:' + Math.max(f.ingresos ? 4 : 0, Math.round(f.ingresos / maxIng * 100)) + '%"></span></div></td>' +
                        '<td class="text-end">' + (f.conversion == null ? '–' : f.conversion + ' %') + '</td></tr>';
                }).join('');

                document.querySelector('#tPaises tbody').innerHTML = d.paises.map(function (p) {
                    return '<tr><td><strong>' + esc(p.nombre) + '</strong></td><td class="text-end">' + n(p.visitas) + '</td><td class="text-end">' + n(p.pedidos) + '</td><td class="text-end">' + n(p.unidades) + '</td><td class="text-end">' + dinero(p.ingresos) + '</td><td class="text-end">' + (p.conversion == null ? '–' : p.conversion + ' %') + '</td></tr>';
                }).join('') || '<tr><td colspan="6" class="text-muted">Sin datos en este período.</td></tr>';

                document.querySelector('#tProductos tbody').innerHTML = d.productos.map(function (p) {
                    return '<tr><td>' + esc(p.nombre) + '</td><td class="text-end">' + n(p.unidades) + '</td><td class="text-end">' + dinero(p.ingresos) + '</td></tr>';
                }).join('') || '<tr><td colspan="3" class="text-muted">Sin ventas en este período.</td></tr>';

                document.getElementById('sucursales').innerHTML = d.sucursales.length ? d.sucursales.map(function (f, i) {
                    return '<div class="mb-3"><div class="d-flex justify-content-between"><strong>' + (i + 1) + '. ' + esc(f.nombre) + (i === 0 ? ' <span class="chip-estado chip-descuento">Mayor potencial</span>' : '') + '</strong><span>' + f.puntaje + '</span></div>' +
                        '<div class="barra-ranking terracota"><span style="width:' + f.puntaje + '%"></span></div>' +
                        '<div class="small text-muted mt-1">' + n(f.pedidos) + ' pedidos · ' + n(f.visitas) + ' visitas · ' + n(f.clientes) + ' clientes · ' + dinero(f.ingresos) + '</div></div>';
                }).join('') : '<p class="text-muted mb-0">Todavía no hay datos suficientes. Cuando los clientes elijan su ubicación y compren, aquí verás los departamentos con más demanda.</p>';

                document.getElementById('nota').textContent = k.sin_ubicacion_visitas > 0
                    ? k.sin_ubicacion_visitas + ' visita(s) todavía no tienen ubicación: el visitante no inició sesión ni eligió su departamento en la barra superior.'
                    : '';
            }

            formulario.addEventListener('change', cargar);
            document.querySelectorAll('[data-rango]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var hoy = new Date(); var ini = new Date(); ini.setDate(hoy.getDate() - (parseInt(b.dataset.rango, 10) - 1));
                    var f = function (x) { return new Date(x.getTime() - x.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };
                    document.getElementById('desde').value = f(ini); document.getElementById('hasta').value = f(hoy); cargar();
                });
            });
            document.getElementById('limpiar').addEventListener('click', function () {
                formulario.reset();
                document.querySelector('[data-rango="30"]').click();
            });
            cargar();
        })();
    </script>
@endpush
