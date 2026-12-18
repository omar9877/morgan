@extends('layouts.admin')

@section('content')
    <h1>Registrar compra</h1>
    <p class="text-muted">La mercancía entra al inventario, el dinero sale de la cuenta elegida y el costo del producto se actualiza con el costo promedio.</p>
    <hr>
    <form method="POST" action="{{ route('admin.compras.store') }}" id="formCompra">
        @csrf
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center"><h4 class="mb-0">Productos comprados</h4><button type="button" class="btn btn-sm btn-primary" id="agregarFila"><i class="bi bi-plus-lg"></i> Agregar producto</button></div>
                    <div class="card-body table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th style="min-width:240px">Producto</th><th style="width:110px">Cantidad</th><th style="width:140px">Costo unitario</th><th class="text-end" style="width:120px">Subtotal</th><th></th></tr></thead>
                            <tbody id="filas"></tbody>
                        </table>
                        @error('items')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">Datos de la compra</h4></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Proveedor</label>
                            <select name="proveedor_id" class="form-select @error('proveedor_id') is-invalid @enderror" required>
                                <option value="">-- Selecciona --</option>
                                @foreach ($proveedores as $p)<option value="{{ $p->id }}" @selected((string) old('proveedor_id') === (string) $p->id)>{{ $p->nombre }}</option>@endforeach
                            </select>
                            <small><a href="{{ route('admin.proveedores.index') }}">Crear proveedor</a></small>
                        </div>
                        <div class="mb-3"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" value="{{ old('fecha', now()->toDateString()) }}" required>
                            <small class="text-muted">Entra al período de gastos que contiene esta fecha (si no hay, se crea uno). <a href="{{ route('admin.periodos.index') }}">Ver períodos</a></small></div>
                        <div class="mb-3"><label class="form-label">Factura / referencia</label><input type="text" name="referencia" class="form-control" maxlength="255" value="{{ old('referencia') }}"></div>
                        <div class="mb-3">
                            <label class="form-label">Pagado desde</label>
                            <select name="cuenta_id" class="form-select" required>@foreach ($cuentas as $c)<option value="{{ $c->id }}" @selected((string) old('cuenta_id') === (string) $c->id)>{{ $c->nombre }}</option>@endforeach</select>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="actualizar_precio_venta" id="actPrecio" value="1" @checked(old('actualizar_precio_venta'))>
                            <label class="form-check-label" for="actPrecio">Recalcular el precio de venta con el nuevo costo</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="confirmar_variacion" id="confVar" value="1" @checked(old('confirmar_variacion'))>
                            <label class="form-check-label" for="confVar">Confirmo los costos <small class="text-muted">(el sistema pide confirmar si un costo cambia más de 30%)</small></label>
                        </div>
                        <div class="mb-3"><label class="form-label">Notas</label><textarea name="notas" rows="2" class="form-control" maxlength="1000">{{ old('notas') }}</textarea></div>
                        <h3 class="text-end">Total: {{ $ajuste->divisa }} <span id="total">0.00</span></h3>
                        <button class="btn btn-success w-100 mt-2">Registrar compra</button>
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
        const opciones = () => '<option value="">-- Selecciona --</option>' + productos.map(p => `<option value="${p.id}" data-costo="${p.costo}">${p.nombre} (${p.codigo}) · stock ${p.stock}</option>`).join('');

        function agregarFila(datos) {
            const i = indice++;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><select name="items[${i}][producto_id]" class="form-select" required>${opciones()}</select></td>
                <td><input type="number" name="items[${i}][cantidad]" class="form-control" min="1" value="1" required></td>
                <td><input type="number" name="items[${i}][costo_unitario]" class="form-control" min="0" step="0.01" required></td>
                <td class="text-end subtotal">0.00</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger quitar"><i class="bi bi-x-lg"></i></button></td>`;
            filas.appendChild(tr);
            const sel = tr.querySelector('select'), cant = tr.querySelector('[name$="[cantidad]"]'), costo = tr.querySelector('[name$="[costo_unitario]"]');
            if (datos) { sel.value = datos.producto_id; cant.value = datos.cantidad; costo.value = datos.costo_unitario; }
            sel.addEventListener('change', () => { const o = sel.selectedOptions[0]; if (o && o.dataset.costo) costo.value = o.dataset.costo; recalcular(); });
            [cant, costo].forEach(e => e.addEventListener('input', recalcular));
            tr.querySelector('.quitar').addEventListener('click', () => { tr.remove(); recalcular(); });
            recalcular();
        }

        function recalcular() {
            let total = 0;
            filas.querySelectorAll('tr').forEach(tr => {
                const c = parseFloat(tr.querySelector('[name$="[cantidad]"]').value) || 0;
                const p = parseFloat(tr.querySelector('[name$="[costo_unitario]"]').value) || 0;
                tr.querySelector('.subtotal').textContent = (c * p).toFixed(2);
                total += c * p;
            });
            document.getElementById('total').textContent = total.toFixed(2);
        }

        document.getElementById('agregarFila').addEventListener('click', () => agregarFila());
        document.getElementById('formCompra').addEventListener('submit', e => { if (!filas.children.length) { e.preventDefault(); alert('Agrega al menos un producto.'); } });

        @if (old('items'))
            @foreach (old('items') as $item)
                agregarFila({producto_id: @json($item['producto_id'] ?? ''), cantidad: @json($item['cantidad'] ?? 1), costo_unitario: @json($item['costo_unitario'] ?? '')});
            @endforeach
        @else
            agregarFila();
        @endif
    </script>
@endpush
