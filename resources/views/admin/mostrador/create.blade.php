@extends('layouts.admin')

@section('titulo', 'Venta de mostrador')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-0">Venta de mostrador</h2>
            <p class="text-muted mb-0">Para ventas fuera de la tienda online (local, WhatsApp, Marketplace). Descuenta el stock y registra el ingreso en finanzas.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.mostrador.store') }}" id="formVenta" autocomplete="off">
        @csrf
        <div class="row">
            <div class="col-lg-7 col-xl-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Productos de la venta</h4>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="agregarFila"><i class="bi bi-plus-lg"></i> Fila manual</button>
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th style="min-width:240px">Producto</th><th style="width:100px">Cantidad</th><th style="width:130px">Precio</th><th class="text-end" style="width:120px">Subtotal</th><th></th></tr></thead>
                            <tbody id="filas"></tbody>
                        </table>
                        <div id="vacio" class="text-center text-muted py-4"><i class="bi bi-upc-scan fs-2 d-block"></i>Busca un producto por código o nombre en la sección de cobro y agrégalo.</div>
                        @error('items')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                        <p class="small text-muted mb-0">El precio ya incluye las promociones vigentes. Puedes cambiarlo a mano si das otro descuento (en ese caso no se aplica la promoción ni el cupón sobre esa línea).</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 col-xl-4">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">Cobro</h4></div>
                    <div class="card-body">

                        {{-- Buscador de productos dentro del cobro --}}
                        <div class="mb-3 position-relative">
                            <label class="form-label" for="buscadorProducto"><i class="bi bi-search"></i> Buscar producto por código o nombre</label>
                            <input type="search" id="buscadorProducto" class="form-control" placeholder="Escribe o escanea el código..." autocomplete="off" maxlength="60" role="combobox" aria-expanded="false" aria-controls="resultadosBusqueda">
                            <div id="resultadosBusqueda" class="list-group mt-1 shadow" role="listbox" style="display:none;position:absolute;z-index:30;left:0;right:0;max-height:340px;overflow:auto;border-radius:16px"></div>
                            <div class="campo-ayuda">Enter agrega el primer resultado · flechas ↑ ↓ para moverte.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="cliente_nombre">Cliente (opcional)</label>
                            <input type="text" id="cliente_nombre" name="cliente_nombre" class="form-control" maxlength="255" value="{{ old('cliente_nombre') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="ubicacion_mostrador">Procedencia del cliente</label>
                            @include('partials.ubicacion_select', ['name' => 'ubicacion', 'id' => 'ubicacion_mostrador', 'valor' => 'BO|La Paz', 'vacio' => 'La Paz (por defecto)'])
                            <div class="campo-ayuda">Alimenta las estadísticas de geografía.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="metodo_pago">Método de pago</label>
                            <select id="metodo_pago" name="metodo_pago" class="form-select" required>
                                @foreach (['EFECTIVO' => 'Efectivo (entra a Caja)', 'QR' => 'QR (entra al Banco)', 'TRANSFERENCIA' => 'Transferencia (entra al Banco)'] as $k => $v)
                                    <option value="{{ $k }}" @selected(old('metodo_pago') === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="cupon">Cupón de descuento (opcional)</label>
                            <input type="text" id="cupon" name="cupon" class="form-control text-uppercase" maxlength="40" value="{{ old('cupon') }}" placeholder="Ej: VERANO10">
                            @error('cupon')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="nota">Nota (opcional)</label>
                            <input type="text" id="nota" name="nota" class="form-control" maxlength="255" value="{{ old('nota') }}">
                        </div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="text-muted">Total</span>
                            <h3 class="mb-0">{{ $ajuste->divisa }} <span id="total">0.00</span></h3>
                        </div>
                        <div class="small text-muted text-end" id="ahorro"></div>
                        <button class="btn btn-success w-100 mt-3 btn-lg"><i class="bi bi-check2-circle"></i> Registrar venta</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        const productos = @json($productos);
        const filas = document.getElementById('filas');
        let indice = 0;

        function opciones() {
            return '<option value="">-- Selecciona --</option>' + productos.map(p =>
                `<option value="${p.id}" data-precio="${p.precio}" data-lista="${p.precio_lista ?? p.precio}" data-stock="${p.stock}">${p.nombre} (${p.codigo}) · stock ${p.stock}</option>`).join('');
        }

        function agregarFila(datos) {
            const i = indice++;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><select name="items[${i}][producto_id]" class="form-select" required>${opciones()}</select></td>
                <td><input type="number" name="items[${i}][cantidad]" class="form-control" min="1" value="1" required></td>
                <td><input type="number" name="items[${i}][precio]" class="form-control" min="0" step="0.01" required></td>
                <td class="text-end subtotal">0.00</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>`;
            filas.appendChild(tr);
            const sel = tr.querySelector('select'), cant = tr.querySelector('[name$="[cantidad]"]'), precio = tr.querySelector('[name$="[precio]"]');
            if (datos) { sel.value = datos.producto_id; cant.value = datos.cantidad; precio.value = datos.precio; }
            sel.addEventListener('change', () => {
                const o = sel.selectedOptions[0];
                if (o && o.dataset.precio) { precio.value = o.dataset.precio; cant.max = o.dataset.stock; }
                recalcular();
            });
            [cant, precio].forEach(e => e.addEventListener('input', recalcular));
            tr.querySelector('.quitar').addEventListener('click', () => { tr.remove(); recalcular(); });
            recalcular();
        }

        function recalcular() {
            let total = 0, lista = 0;
            filas.querySelectorAll('tr').forEach(tr => {
                const c = parseFloat(tr.querySelector('[name$="[cantidad]"]').value) || 0;
                const p = parseFloat(tr.querySelector('[name$="[precio]"]').value) || 0;
                const o = tr.querySelector('select').selectedOptions[0];
                tr.querySelector('.subtotal').textContent = (c * p).toFixed(2);
                total += c * p;
                lista += c * (o && o.dataset.lista ? parseFloat(o.dataset.lista) : p);
            });
            document.getElementById('total').textContent = total.toFixed(2);
            document.getElementById('ahorro').textContent = lista - total > 0.004 ? 'Ahorro por ofertas: ' + (lista - total).toFixed(2) + ' (un cupón se descuenta al registrar)' : '';
            document.getElementById('vacio').style.display = filas.children.length ? 'none' : '';
        }

        // ---- Buscador de productos (en la sección de cobro): por código o nombre
        const urlBuscar = @json(route('admin.productos.buscar'));
        const cuadro = document.getElementById('buscadorProducto'), lista = document.getElementById('resultadosBusqueda');
        let espera = null, numero = 0, resultados = [], activo = -1;
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

        function marcarActivo() {
            lista.querySelectorAll('[data-i]').forEach(el => el.classList.toggle('active', Number(el.dataset.i) === activo));
            const el = lista.querySelector('.active'); if (el) { el.scrollIntoView({block: 'nearest'}); }
        }

        function pintar(d) {
            resultados = d.resultados || [];
            activo = resultados.findIndex(p => p.disponible);
            lista.style.display = '';
            cuadro.setAttribute('aria-expanded', 'true');
            if (!resultados.length) { lista.innerHTML = `<div class="list-group-item text-muted small">${esc(d.mensaje || 'Sin resultados.')}</div>`; return; }
            lista.innerHTML = resultados.map((p, i) => `
                <button type="button" role="option" data-i="${i}" ${p.disponible ? '' : 'disabled'} class="list-group-item list-group-item-action d-flex align-items-center gap-2 ${i === activo ? 'active' : ''}">
                    ${p.imagen ? `<img src="${esc(p.imagen)}" width="40" height="40" class="rounded" style="object-fit:cover" alt="">` : '<span class="rounded d-inline-flex align-items-center justify-content-center bg-light text-dark" style="width:40px;height:40px"><i class="bi bi-image"></i></span>'}
                    <span class="flex-grow-1 text-start" style="min-width:0">
                        <strong class="d-block text-truncate">${esc(p.nombre)}</strong>
                        <small class="d-block">Cód. ${esc(p.codigo)} · ${p.disponible ? 'Stock ' + p.stock : 'Agotado'}</small>
                    </span>
                    <span class="text-end text-nowrap">
                        ${p.precio_lista_texto ? `<small class="text-decoration-line-through d-block opacity-75">${esc(p.precio_lista_texto)}</small>` : ''}
                        <strong>${esc(p.precio_texto)}</strong>
                        ${p.oferta ? `<small class="d-block">${esc(p.oferta)}</small>` : ''}
                    </span>
                </button>`).join('');
        }

        function cerrar() { lista.style.display = 'none'; cuadro.setAttribute('aria-expanded', 'false'); }

        function agregarProducto(p) {
            if (!p || !p.disponible) { return; }
            const id = String(p.id);
            const existente = [...filas.querySelectorAll('select')].find(sel => sel.value === id);
            if (existente) {
                const cant = existente.closest('tr').querySelector('[name$="[cantidad]"]');
                if (parseInt(cant.value || 0) + 1 <= parseInt(p.stock)) { cant.value = parseInt(cant.value || 0) + 1; recalcular(); }
                else { Swal.fire({icon: 'info', title: 'No hay más unidades disponibles de este producto.', timer: 2200, showConfirmButton: false}); }
            } else {
                const vacia = [...filas.querySelectorAll('select')].find(sel => !sel.value);
                if (vacia) { vacia.closest('tr').remove(); }
                agregarFila({producto_id: id, cantidad: 1, precio: p.precio});
                filas.lastElementChild.querySelector('select').dispatchEvent(new Event('change'));
            }
            cuadro.value = ''; cerrar(); cuadro.focus();
        }

        cuadro.addEventListener('input', () => {
            clearTimeout(espera);
            const q = cuadro.value.trim();
            if (q.length < 1) { cerrar(); return; }
            espera = setTimeout(() => {
                const mio = ++numero;
                fetch(urlBuscar + '?q=' + encodeURIComponent(q), {headers: {'Accept': 'application/json'}})
                    .then(r => r.ok ? r.json() : Promise.reject())
                    .then(d => { if (mio === numero) { pintar(d); } })
                    .catch(() => { lista.style.display = ''; lista.innerHTML = '<div class="list-group-item text-danger small">No se pudo buscar. Revisa tu conexión.</div>'; });
            }, 200);
        });

        cuadro.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!resultados.length) { return; }
                let i = activo, paso = e.key === 'ArrowDown' ? 1 : -1;
                for (let n = 0; n < resultados.length; n++) { i = (i + paso + resultados.length) % resultados.length; if (resultados[i].disponible) { activo = i; break; } }
                marcarActivo();
            } else if (e.key === 'Enter') {
                e.preventDefault(); // Enter en el buscador no envía la venta
                if (activo >= 0 && resultados[activo]) { agregarProducto(resultados[activo]); }
            } else if (e.key === 'Escape') { cerrar(); }
        });

        lista.addEventListener('click', e => {
            const b = e.target.closest('[data-i]'); if (!b) { return; }
            agregarProducto(resultados[Number(b.dataset.i)]);
        });
        document.addEventListener('click', e => { if (!lista.contains(e.target) && e.target !== cuadro) { cerrar(); } });

        document.getElementById('cupon').addEventListener('input', e => { e.target.value = e.target.value.toUpperCase().replace(/\s+/g, ''); });
        document.getElementById('agregarFila').addEventListener('click', () => agregarFila());
        document.getElementById('formVenta').addEventListener('submit', e => {
            if (!filas.children.length) { e.preventDefault(); Swal.fire({icon: 'warning', title: 'Agrega al menos un producto.'}); }
        });

        @if (old('items'))
            @foreach (old('items') as $item)
                agregarFila({producto_id: @json($item['producto_id'] ?? ''), cantidad: @json($item['cantidad'] ?? 1), precio: @json($item['precio'] ?? '')});
            @endforeach
        @endif
        recalcular();
        cuadro.focus();
    </script>
@endpush
