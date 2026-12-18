{{--
    Costos adicionales + vista previa del precio de venta.
    Variables: $ajuste (configuración global) y, al editar, $producto (de ahí salen los costos guardados)
    Requiere en el formulario los campos con id "precio_compra" y "porcentaje_ganancia".
--}}
@php
    $guardados = isset($producto)
        ? $producto->costos->map(fn ($c) => ['concepto' => $c->concepto, 'monto' => $c->monto])->all()
        : [];
    $filas = old('costos', $guardados);
    $siguiente = count($filas) ? ((int) max(array_keys($filas))) + 1 : 0;
    $divisa = $ajuste->divisa ?? '';
    $global = (float) ($ajuste->porcentaje_ganancia ?? 0);
    $tipoCambio = (float) ($ajuste->tipo_cambio ?? 1);
    // % de gastos (viaje + fijos) que ya lleva el costo de este producto, según el último período en que se compró
    $factorGastos = isset($producto) ? (float) $producto->factor_gastos : 0.0;
@endphp

<div class="row mt-3">
    <div class="col-md-12">
        <div class="card border">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Costos propios y precio de venta</h5>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btn_agregar_costo">
                    <i class="bi bi-plus-circle"></i> Agregar costo
                </button>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-2">
                    Solo costos propios de este producto (empaque, accesorio, etc.). Los gastos compartidos
                    (viaje, alquiler, internet) NO se anotan aquí: se reparten solos desde
                    <a href="{{ route('admin.periodos.index') }}">Gastos por período</a>.
                    El precio de venta se calcula solo:
                    (precio de compra con gastos repartidos + costos propios) × (1 + % de ganancia).
                </p>
                @if ($factorGastos > 0)
                    <div class="alert alert-info py-2 small">
                        Este producto lleva <strong>+{{ number_format($factorGastos * 100, 2) }}%</strong> de gastos repartidos
                        (viaje y gastos fijos del último período en que se compró).
                    </div>
                @endif

                @foreach ($errors->get('costos.*') as $mensajes)
                    @foreach ($mensajes as $mensaje)
                        <small class="text-danger d-block">{{ $mensaje }}</small>
                    @endforeach
                @endforeach

                <div id="lista_costos">
                    @foreach ($filas as $i => $fila)
                        <div class="row g-2 mb-2 fila-costo">
                            <div class="col-md-6">
                                <input type="text" name="costos[{{ $i }}][concepto]" class="form-control"
                                    placeholder="Concepto (ej. Flete)" maxlength="100"
                                    value="{{ $fila['concepto'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <div class="input-group">
                                    <span class="input-group-text">{{ $divisa }}</span>
                                    <input type="number" name="costos[{{ $i }}][monto]"
                                        class="form-control monto-costo" placeholder="0.00" step="0.01" min="0"
                                        value="{{ $fila['monto'] ?? '' }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-outline-danger w-100 btn-quitar-costo">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <hr>
                <div class="row text-center">
                    <div class="col-md-3">
                        <small class="text-muted d-block">Costo total</small>
                        <h5 id="vista_costo_total">0.00</h5>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">% de ganancia aplicado</small>
                        <h5 id="vista_porcentaje">0</h5>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Precio de venta ({{ $divisa }})</small>
                        <h4 id="vista_precio_venta" class="text-success">0.00</h4>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Equivale en USD</small>
                        <h5 id="vista_precio_usd">—</h5>
                    </div>
                </div>
                <small class="text-muted">Vista previa: el valor definitivo se calcula al guardar.</small>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var PORCENTAJE_GLOBAL = {{ $global }};
        var TIPO_CAMBIO = {{ $tipoCambio }};
        var FACTOR_GASTOS = {{ $factorGastos }};
        var DIVISA = @json($divisa);
        var siguiente = {{ $siguiente }};
        var lista = document.getElementById('lista_costos');

        function num(valor) {
            var n = parseFloat(valor);
            return isNaN(n) ? 0 : n;
        }

        function actualizar() {
            var compra = num(document.getElementById('precio_compra').value);
            var extra = 0;
            document.querySelectorAll('.monto-costo').forEach(function (campo) {
                extra += num(campo.value);
            });

            var propio = document.getElementById('porcentaje_ganancia').value;
            var porcentaje = propio !== '' ? num(propio) : PORCENTAJE_GLOBAL;

            var costo = compra * (1 + FACTOR_GASTOS) + extra;
            var venta = Math.round(costo * (1 + porcentaje / 100)); // el precio de venta es un número entero

            document.getElementById('vista_costo_total').textContent = costo.toFixed(2);
            document.getElementById('vista_porcentaje').textContent = porcentaje + '%';
            document.getElementById('vista_precio_venta').textContent = venta;
            document.getElementById('vista_precio_usd').textContent =
                (TIPO_CAMBIO > 0 && TIPO_CAMBIO !== 1) ? 'USD ' + (venta / TIPO_CAMBIO).toFixed(2) : '—';
        }

        document.getElementById('btn_agregar_costo').addEventListener('click', function () {
            var fila = document.createElement('div');
            fila.className = 'row g-2 mb-2 fila-costo';
            fila.innerHTML =
                '<div class="col-md-6"><input type="text" name="costos[' + siguiente + '][concepto]" ' +
                'class="form-control" placeholder="Concepto (ej. Flete)" maxlength="100"></div>' +
                '<div class="col-md-4"><div class="input-group"><span class="input-group-text"></span>' +
                '<input type="number" name="costos[' + siguiente + '][monto]" class="form-control monto-costo" ' +
                'placeholder="0.00" step="0.01" min="0"></div></div>' +
                '<div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100 btn-quitar-costo">' +
                '<i class="bi bi-trash"></i></button></div>';
            fila.querySelector('.input-group-text').textContent = DIVISA;
            lista.appendChild(fila);
            siguiente++;
        });

        lista.addEventListener('click', function (e) {
            var boton = e.target.closest('.btn-quitar-costo');
            if (boton) {
                boton.closest('.fila-costo').remove();
                actualizar();
            }
        });

        document.addEventListener('input', function (e) {
            if (e.target.id === 'precio_compra' || e.target.id === 'porcentaje_ganancia' ||
                e.target.classList.contains('monto-costo')) {
                actualizar();
            }
        });

        actualizar();
    });
</script>
