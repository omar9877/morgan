{{-- Buscador rápido de productos para agregar al carrito (pago manual). Busca por nombre, código o categoría. --}}
@php $categoriasBuscador = \App\Http\Controllers\ProductoBuscadorController::categorias(); @endphp
<div class="cl-card mb-4" id="buscadorRapido">
    <div class="cl-head"><h5><i class="bi bi-search"></i> ¿Falta algo? Busca y agrega productos</h5></div>
    <div class="cl-body">
        <div class="row g-2">
            <div class="col-md-8"><input type="search" id="brTexto" class="form-control" placeholder="Nombre, código o categoría..." autocomplete="off" maxlength="60" aria-label="Buscar productos"></div>
            <div class="col-md-4">
                <select id="brCategoria" class="form-select" aria-label="Categoría">
                    <option value="">Todas las categorías</option>
                    @foreach ($categoriasBuscador as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="brDisponibles" checked><label class="form-check-label small" for="brDisponibles">Mostrar solo productos disponibles</label></div>
        <div id="brResultados" class="mt-3" aria-live="polite"></div>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            const texto = document.getElementById('brTexto'), categoria = document.getElementById('brCategoria');
            const disponibles = document.getElementById('brDisponibles'), caja = document.getElementById('brResultados');
            const urlBuscar = @json(route('web.productos.rapido')), urlAgregar = @json(route('web.carrito.store')), token = @json(csrf_token());
            let temporizador = null, pedido = 0;

            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

            function pintar(datos) {
                if (!datos.resultados.length) { caja.innerHTML = `<p class="text-muted small mb-0">${esc(datos.mensaje || 'Sin resultados.')}</p>`; return; }
                caja.innerHTML = datos.resultados.map(p => `
                    <div class="d-flex align-items-center gap-3 border-bottom py-2">
                        ${p.imagen ? `<img src="${esc(p.imagen)}" alt="" width="56" height="56" class="rounded" style="object-fit:cover">` : '<span class="cl-avatar" style="width:56px;height:56px;border-radius:8px"><i class="bi bi-image"></i></span>'}
                        <div class="flex-grow-1">
                            <a href="${esc(p.url)}" class="fw-semibold">${esc(p.nombre)}</a>
                            <div class="small text-muted">Cód. ${esc(p.codigo)} · ${esc(p.categoria || 'Sin categoría')}</div>
                            <div class="small">${p.disponible ? `<span class="text-success">Disponible: ${p.stock}</span>` : `<span class="text-danger">${p.estado === 'retirado' ? 'Producto retirado' : 'Agotado'}</span>`}</div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold">${esc(p.precio_texto)}</div>
                            ${p.disponible ? `<form method="POST" action="${urlAgregar}" class="mt-1">
                                <input type="hidden" name="_token" value="${token}"><input type="hidden" name="producto_id" value="${p.id}"><input type="hidden" name="cantidad" value="1">
                                <button class="btn btn-sm btn-dark"><i class="bi bi-cart-plus"></i> Agregar</button></form>` : ''}
                        </div>
                    </div>`).join('');
            }

            function buscar() {
                const q = texto.value.trim(), cat = categoria.value;
                if (q.length < 2 && !cat) { caja.innerHTML = ''; return; }
                const mio = ++pedido;
                const params = new URLSearchParams({q, categoria: cat, disponibles: disponibles.checked ? 1 : 0});
                caja.innerHTML = '<p class="text-muted small mb-0">Buscando...</p>';
                fetch(urlBuscar + '?' + params, {headers: {'Accept': 'application/json'}})
                    .then(r => r.ok ? r.json() : Promise.reject())
                    .then(d => { if (mio === pedido) pintar(d); })
                    .catch(() => { if (mio === pedido) caja.innerHTML = '<p class="text-danger small mb-0">No se pudo buscar. Inténtalo otra vez.</p>'; });
            }

            texto.addEventListener('input', () => { clearTimeout(temporizador); temporizador = setTimeout(buscar, 300); });
            categoria.addEventListener('change', buscar);
            disponibles.addEventListener('change', buscar);
        })();
    </script>
@endpush
