@extends('layouts.admin')

@section('content')
    <h1>Estadísticas</h1>
    <p class="text-muted">Datos reales de las ventas pagadas, netas de devoluciones, en {{ $ajuste->divisa }}.</p>
    <hr>

    <div class="card">
        <div class="card-body">
            <form id="filtros" class="row g-2 align-items-end">
                <div class="col-md-2"><label class="form-label small">Desde</label><input type="date" id="desde" class="form-control"></div>
                <div class="col-md-2"><label class="form-label small">Hasta</label><input type="date" id="hasta" class="form-control"></div>
                <div class="col-md-2"><label class="form-label small">Agrupar por</label>
                    <select id="agrupar" class="form-select"><option value="dia">Día</option><option value="semana">Semana</option><option value="mes">Mes</option><option value="anio">Año</option></select></div>
                <div class="col-md-2"><div class="form-check mt-4"><input class="form-check-input" type="checkbox" id="comparar"><label class="form-check-label" for="comparar">Comparar con el período anterior</label></div></div>
                <div class="col-md-4 d-flex flex-wrap gap-1">
                    <button type="button" class="btn btn-outline-secondary btn-sm atajo" data-dias="7">7 días</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm atajo" data-dias="30">30 días</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm atajo" data-mes="1">Este mes</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm atajo" data-anio="1">Este año</button>
                    <button type="submit" class="btn btn-primary btn-sm">Aplicar</button>
                </div>
            </form>
            <div id="aviso" class="small text-muted mt-2"></div>
        </div>
    </div>

    @php
        $kpisTitulos = ['Ingresos (ventas netas)', 'Costo de lo vendido', 'Gastos operativos', 'Beneficio neto', 'Margen de ganancia', 'Pedidos pagados', 'Costos de adquisición (compras)', 'Devoluciones y mermas'];
    @endphp
    <div class="row fila-igual" id="kpis" aria-busy="true">
        @foreach ($kpisTitulos as $kpiTitulo)
            <div class="col-6 col-lg-3 kpi-fijo"><div class="card"><div class="card-body py-3"><h6 class="text-muted mb-1" title="{{ $kpiTitulo }}">{{ $kpiTitulo }}</h6><h4 class="mb-0">–</h4></div></div></div>
        @endforeach
    </div>

    <div class="row fila-igual">
        <div class="col-lg-8"><div class="card"><div class="card-header"><h5 class="mb-0">Ventas</h5></div><div class="card-body"><div class="grafico-fijo"><canvas id="cVentas"></canvas></div></div></div></div>
        <div class="col-lg-4"><div class="card"><div class="card-header"><h5 class="mb-0">Pedidos pagados</h5></div><div class="card-body"><div class="grafico-fijo"><canvas id="cPedidos"></canvas></div></div></div></div>
    </div>
    <div class="row fila-igual">
        <div class="col-lg-8"><div class="card"><div class="card-header"><h5 class="mb-0">Finanzas: ingresos, costos, gastos y beneficio</h5></div><div class="card-body"><div class="grafico-fijo"><canvas id="cFinanzas"></canvas></div></div></div></div>
        <div class="col-lg-4"><div class="card"><div class="card-header"><h5 class="mb-0">Ingresos por categoría</h5></div><div class="card-body"><div class="grafico-fijo"><canvas id="cCategorias"></canvas></div></div></div></div>
    </div>
    <div class="row fila-igual">
        <div class="col-lg-6"><div class="card"><div class="card-header"><h5 class="mb-0">Productos más vendidos</h5></div><div class="card-body"><div class="grafico-fijo"><canvas id="cTop"></canvas></div></div></div></div>
        <div class="col-lg-6"><div class="card"><div class="card-header"><h5 class="mb-0">Mayor rentabilidad</h5></div><div class="card-body"><div class="grafico-fijo"><canvas id="cRentables"></canvas></div></div></div></div>
    </div>
    <div class="row fila-igual">
        <div class="col-lg-6"><div class="card"><div class="card-header"><h5 class="mb-0">Menor movimiento</h5></div><div class="card-body"><div class="table-responsive tabla-fija"><table class="table table-sm mb-0"><thead><tr><th>Producto</th><th class="text-end">Vendidas</th><th class="text-end">Stock</th></tr></thead><tbody id="tMenos"></tbody></table></div></div></div></div>
        <div class="col-lg-6"><div class="card"><div class="card-header"><h5 class="mb-0">Más populares (estrellas)</h5></div><div class="card-body"><div class="table-responsive tabla-fija"><table class="table table-sm mb-0"><thead><tr><th>Producto</th><th>Estrellas</th><th class="text-end">Puntaje</th></tr></thead><tbody id="tPopulares"></tbody></table></div></div></div></div>
    </div>
    <div class="card"><div class="card-header"><h5 class="mb-0">Rendimiento por categoría</h5></div><div class="card-body"><div class="table-responsive tabla-fija"><table class="table table-sm mb-0"><thead><tr><th>Categoría</th><th class="text-end">Unidades</th><th class="text-end">Ingresos</th><th class="text-end">Beneficio</th></tr></thead><tbody id="tCategorias"></tbody></table></div></div></div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        Chart.defaults.font.family = '"Figtree", system-ui, sans-serif';
        Chart.defaults.color = ssColor('text-soft');
        // Tamaño fijo: el alto lo da la caja .grafico-fijo (no el ancho), sin animaciones de tamaño
        Chart.defaults.maintainAspectRatio = false;
        Chart.defaults.animation = false;
        Chart.defaults.resizeDelay = 120;
        const URL_DATOS = @json(route('admin.estadisticas.datos'));
        const DIVISA = @json($ajuste->divisa);
        const fmt = n => Number(n).toLocaleString('es-BO', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        const esc = t => String(t).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
        const $ = id => document.getElementById(id);
        const iso = f => f.toISOString().slice(0, 10);

        function grafico(id, config) {
            const previo = Chart.getChart(id);
            if (previo) previo.destroy();
            return new Chart($(id), config);
        }

        function establecerRango(desde, hasta) { $('desde').value = iso(desde); $('hasta').value = iso(hasta); }

        document.querySelectorAll('.atajo').forEach(b => b.addEventListener('click', () => {
            const hoy = new Date(); let desde = new Date();
            if (b.dataset.dias) desde.setDate(hoy.getDate() - (parseInt(b.dataset.dias) - 1));
            if (b.dataset.mes) desde = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
            if (b.dataset.anio) { desde = new Date(hoy.getFullYear(), 0, 1); $('agrupar').value = 'mes'; }
            establecerRango(desde, hoy); cargar();
        }));
        $('filtros').addEventListener('submit', e => { e.preventDefault(); cargar(); });

        function kpi(titulo, valor, clase = '') {
            return `<div class="col-6 col-lg-3 kpi-fijo"><div class="card"><div class="card-body py-3"><h6 class="text-muted mb-1" title="${esc(titulo)}">${titulo}</h6><h4 class="mb-0 ${clase}" title="${esc(valor)}">${valor}</h4></div></div></div>`;
        }

        async function cargar() {
            const params = new URLSearchParams({desde: $('desde').value, hasta: $('hasta').value, agrupar: $('agrupar').value});
            if ($('comparar').checked) params.set('comparar', '1');
            const r = await fetch(URL_DATOS + '?' + params.toString(), {headers: {'Accept': 'application/json'}});
            const d = await r.json();

            $('desde').value = d.rango.desde; $('hasta').value = d.rango.hasta; $('agrupar').value = d.rango.agrupar;
            const t = d.totales;
            $('aviso').textContent = d.lineas_sin_costo > 0 ? `Atención: ${d.lineas_sin_costo} línea(s) de ventas antiguas no tienen costo guardado y se contaron con costo 0.` : '';

            $('kpis').innerHTML =
                kpi('Ingresos (ventas netas)', DIVISA + ' ' + fmt(t.ingresos), 'text-primary') +
                kpi('Costo de lo vendido', DIVISA + ' ' + fmt(t.costo_ventas)) +
                kpi('Gastos operativos', DIVISA + ' ' + fmt(t.gastos_operativos)) +
                kpi('Beneficio neto', DIVISA + ' ' + fmt(t.beneficio_neto), t.beneficio_neto >= 0 ? 'text-success' : 'text-danger') +
                kpi('Margen de ganancia', t.margen + ' %', t.margen >= 0 ? 'text-success' : 'text-danger') +
                kpi('Pedidos pagados', t.pedidos) +
                kpi('Costos de adquisición (compras)', DIVISA + ' ' + fmt(t.compras)) +
                kpi('Devoluciones y mermas', DIVISA + ' ' + fmt(t.reembolsos + t.mermas), 'text-danger');
            $('kpis').removeAttribute('aria-busy');

            const dsVentas = [
                {type: 'bar', label: 'Ventas netas', data: d.ventas.netas, backgroundColor: ssAlpha('chart-1', .85)},
            ];
            if (d.comparacion) dsVentas.push({type: 'line', label: 'Período anterior (' + d.comparacion.rango.desde + ' a ' + d.comparacion.rango.hasta + ')', data: d.comparacion.netas, borderColor: ssColor('text'), borderDash: [5, 4], tension: .3});
            grafico('cVentas', {type: 'bar', data: {labels: d.etiquetas, datasets: dsVentas}, options: {interaction: {mode: 'index', intersect: false}}});

            grafico('cPedidos', {type: 'bar', data: {labels: d.etiquetas, datasets: [{label: 'Pedidos', data: d.ventas.pedidos, backgroundColor: ssColor('chart-2')}]}, options: {plugins: {legend: {display: false}}}});

            grafico('cFinanzas', {type: 'bar', data: {labels: d.etiquetas, datasets: [
                {type: 'bar', label: 'Ingresos', data: d.finanzas.ingresos, backgroundColor: ssAlpha('chart-1', .8)},
                {type: 'bar', label: 'Costo de ventas', data: d.finanzas.costos, backgroundColor: ssAlpha('chart-5', .65)},
                {type: 'bar', label: 'Gastos operativos', data: d.finanzas.gastos, backgroundColor: ssAlpha('danger', .7)},
                {type: 'line', label: 'Beneficio neto', data: d.finanzas.beneficio, borderColor: ssColor('chart-4'), tension: .3},
            ]}, options: {interaction: {mode: 'index', intersect: false}}});

            const cats = d.categorias.filter(c => c.ingresos > 0);
            grafico('cCategorias', {type: 'doughnut', data: {labels: cats.map(c => c.categoria), datasets: [{data: cats.map(c => c.ingresos), backgroundColor: [1, 2, 3, 4, 5, 6, 7, 8].map(function (i) { return ssColor('chart-' + i); }), borderColor: ssColor('surface'), borderWidth: 2}]}});

            const top = d.productos.mas_vendidos.slice(0, 8);
            grafico('cTop', {type: 'bar', data: {labels: top.map(p => p.nombre), datasets: [{label: 'Unidades', data: top.map(p => p.unidades), backgroundColor: ssColor('chart-1')}]}, options: {indexAxis: 'y', plugins: {legend: {display: false}}}});

            const ren = d.productos.mas_rentables.slice(0, 8);
            grafico('cRentables', {type: 'bar', data: {labels: ren.map(p => p.nombre), datasets: [{label: 'Beneficio', data: ren.map(p => p.beneficio), backgroundColor: ssColor('chart-4')}]}, options: {indexAxis: 'y', plugins: {legend: {display: false}}}});

            $('tMenos').innerHTML = d.productos.menos_movimiento.map(p => `<tr><td>${esc(p.nombre)}</td><td class="text-end">${p.unidades}</td><td class="text-end">${p.stock}</td></tr>`).join('') || '<tr><td colspan="3" class="text-muted">Sin datos</td></tr>';
            $('tPopulares').innerHTML = d.productos.populares.map(p => `<tr><td>${esc(p.nombre)}</td><td class="text-warning">${'★'.repeat(p.estrellas || 0)}${'☆'.repeat(5 - (p.estrellas || 0))}</td><td class="text-end">${p.puntaje}</td></tr>`).join('') || '<tr><td colspan="3" class="text-muted">Aún no hay productos con historial suficiente (se necesitan al menos 2 pedidos).</td></tr>';
            $('tCategorias').innerHTML = d.categorias.map(c => `<tr><td>${esc(c.categoria)}</td><td class="text-end">${c.unidades}</td><td class="text-end">${fmt(c.ingresos)}</td><td class="text-end">${fmt(c.beneficio)}</td></tr>`).join('');
        }

        const hoy = new Date(), inicio = new Date(); inicio.setDate(hoy.getDate() - 29);
        establecerRango(inicio, hoy);
        cargar();
    </script>
@endpush
