{{-- Selector de productos con buscador. Parámetros: $productos (id, nombre, codigo, precio, categoria, stock), $seleccionados (ids), $divisa --}}
<div class="selector-wrap" id="selectorProductos">
    <div class="row g-2 mb-2">
        <div class="col-md-7">
            <input type="search" class="form-control" id="selBuscar" placeholder="Buscar por código o nombre..." autocomplete="off">
        </div>
        <div class="col-md-5">
            <select class="form-select" id="selCategoria">
                <option value="">Todas las categorías</option>
                @foreach (collect($productos)->pluck('categoria')->unique()->sort() as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-2">
        <button type="button" class="btn btn-sm btn-outline-primary" id="selTodos">Marcar los visibles</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="selNinguno">Quitar los visibles</button>
        <span class="ms-auto small text-muted align-self-center"><strong id="selCuenta">0</strong> seleccionado(s)</span>
    </div>
    <div class="selector-productos">
        @foreach ($productos as $p)
            <label data-texto="{{ mb_strtolower($p['nombre'] . ' ' . $p['codigo']) }}" data-cat="{{ $p['categoria'] }}" class="{{ in_array($p['id'], $seleccionados, true) ? 'marcado' : '' }}">
                <input type="checkbox" class="form-check-input mt-0" name="productos[]" value="{{ $p['id'] }}" @checked(in_array($p['id'], $seleccionados, true))>
                <span class="flex-grow-1">
                    <strong>{{ $p['nombre'] }}</strong>
                    <span class="d-block small text-muted">{{ $p['codigo'] }} · {{ $p['categoria'] }} · stock {{ $p['stock'] }}</span>
                </span>
                <span class="text-nowrap fw-bold">{{ $divisa }} {{ \App\Support\Dinero::formato($p['precio']) }}</span>
            </label>
        @endforeach
    </div>
    @error('productos')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
</div>
@push('scripts')
<script>
    (function () {
        var raiz = document.getElementById('selectorProductos');
        if (!raiz) { return; }
        var filas = Array.prototype.slice.call(raiz.querySelectorAll('.selector-productos label'));
        var buscar = document.getElementById('selBuscar'), cat = document.getElementById('selCategoria');
        function visibles() { return filas.filter(function (f) { return f.style.display !== 'none'; }); }
        function contar() {
            document.getElementById('selCuenta').textContent = raiz.querySelectorAll('input[type=checkbox]:checked').length;
            filas.forEach(function (f) { f.classList.toggle('marcado', f.querySelector('input').checked); });
        }
        function filtrar() {
            var q = buscar.value.trim().toLowerCase(), c = cat.value;
            filas.forEach(function (f) {
                var ok = (!q || f.dataset.texto.indexOf(q) > -1) && (!c || f.dataset.cat === c);
                f.style.display = ok ? '' : 'none';
            });
        }
        buscar.addEventListener('input', filtrar); cat.addEventListener('change', filtrar);
        raiz.addEventListener('change', contar);
        document.getElementById('selTodos').addEventListener('click', function () { visibles().forEach(function (f) { f.querySelector('input').checked = true; }); contar(); });
        document.getElementById('selNinguno').addEventListener('click', function () { visibles().forEach(function (f) { f.querySelector('input').checked = false; }); contar(); });
        contar();
    })();
</script>
@endpush
