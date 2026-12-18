@extends('layouts.admin')

@section('titulo', $cupon->exists ? 'Editar cupón' : 'Nuevo cupón')

@section('content')
    @php
        $d = $ajuste->divisa ?? '';
        $editando = $cupon->exists;
        $aplica = old('aplica_a', $cupon->aplica_a);
        $num = fn ($v) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">{{ $editando ? 'Editar cupón ' . $cupon->codigo : 'Nuevo cupón' }}</h2>
        <a href="{{ route('admin.cupones.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <form action="{{ $editando ? route('admin.cupones.update', $cupon->id) : route('admin.cupones.store') }}" method="POST" novalidate>
        @csrf
        @if ($editando) @method('PUT') @endif

        <div class="row">
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header"><h4>Código y descuento</h4></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="codigo">Código del cupón</label>
                            <div class="input-group">
                                <input type="text" id="codigo" name="codigo" maxlength="40" class="form-control text-uppercase @error('codigo') is-invalid @enderror" value="{{ old('codigo', $cupon->codigo) }}" placeholder="Ej: VERANO10" required style="font-family:ui-monospace,monospace;font-weight:700;letter-spacing:.05em">
                                <button type="button" class="btn btn-outline-primary" id="generarCodigo" title="Generar un código al azar"><i class="bi bi-magic"></i> Generar</button>
                            </div>
                            @error('codigo')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                            <div class="campo-ayuda">Letras, números, guion y guion bajo. El cliente lo escribe sin importar mayúsculas.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="descripcion">Descripción <span class="text-muted fw-normal">(interna)</span></label>
                            <input type="text" id="descripcion" name="descripcion" maxlength="255" class="form-control" value="{{ old('descripcion', $cupon->descripcion) }}" placeholder="Ej: Campaña de verano">
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="tipo">Tipo</label>
                                <select id="tipo" name="tipo" class="form-select">
                                    @foreach (\App\Models\Cupon::TIPOS as $v => $et)<option value="{{ $v }}" @selected(old('tipo', $cupon->tipo) === $v)>{{ $et }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="valor">Valor</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0.01" id="valor" name="valor" class="form-control @error('valor') is-invalid @enderror" value="{{ old('valor', $num($cupon->valor)) }}" required>
                                    <span class="input-group-text" id="valorUnidad">%</span>
                                </div>
                                @error('valor')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="fecha_inicio">Empieza</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control @error('fecha_inicio') is-invalid @enderror" value="{{ old('fecha_inicio', optional($cupon->fecha_inicio)->toDateString()) }}" required>
                                @error('fecha_inicio')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="fecha_fin">Termina <span class="text-muted fw-normal">(opcional)</span></label>
                                <input type="date" id="fecha_fin" name="fecha_fin" class="form-control @error('fecha_fin') is-invalid @enderror" value="{{ old('fecha_fin', optional($cupon->fecha_fin)->toDateString()) }}">
                                @error('fecha_fin')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="form-check form-switch">
                            <input type="hidden" name="activo" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" value="1" @checked(old('activo', $cupon->activo))>
                            <label class="form-check-label" for="activo">Activo (se puede usar dentro de las fechas)</label>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h4>Condiciones de uso</h4></div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="usos_maximos">Usos totales</label>
                                <input type="number" min="1" id="usos_maximos" name="usos_maximos" class="form-control @error('usos_maximos') is-invalid @enderror" value="{{ old('usos_maximos', $cupon->usos_maximos) }}" placeholder="Sin límite">
                                @error('usos_maximos')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="usos_por_usuario">Usos por cliente</label>
                                <input type="number" min="1" id="usos_por_usuario" name="usos_por_usuario" class="form-control @error('usos_por_usuario') is-invalid @enderror" value="{{ old('usos_por_usuario', $cupon->usos_por_usuario) }}" placeholder="Sin límite">
                                @error('usos_por_usuario')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="monto_minimo">Compra mínima <span class="text-muted fw-normal">(opcional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text">{{ $d }}</span>
                                <input type="number" step="0.01" min="0" id="monto_minimo" name="monto_minimo" class="form-control @error('monto_minimo') is-invalid @enderror" value="{{ old('monto_minimo', $num($cupon->monto_minimo)) }}" placeholder="Sin mínimo">
                            </div>
                            @error('monto_minimo')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="solo_primera_compra" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="solo_primera_compra" name="solo_primera_compra" value="1" @checked(old('solo_primera_compra', $cupon->solo_primera_compra))>
                            <label class="form-check-label" for="solo_primera_compra">Solo para la primera compra del cliente</label>
                        </div>
                        <div class="form-check form-switch">
                            <input type="hidden" name="excluir_en_oferta" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="excluir_en_oferta" name="excluir_en_oferta" value="1" @checked(old('excluir_en_oferta', $cupon->excluir_en_oferta))>
                            <label class="form-check-label" for="excluir_en_oferta">No sumar a productos que ya tienen descuento o promoción</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header"><h4>¿Dónde se puede usar?</h4></div>
                    <div class="card-body">
                        <div class="d-flex gap-2 mb-3">
                            <label class="flex-fill border rounded-4 p-2 px-3" style="cursor:pointer"><input type="radio" class="form-check-input me-1" name="aplica_a" value="todos" @checked($aplica !== 'productos')> <strong>Toda la tienda</strong><span class="d-block small text-muted">Sobre el total del carrito</span></label>
                            <label class="flex-fill border rounded-4 p-2 px-3" style="cursor:pointer"><input type="radio" class="form-check-input me-1" name="aplica_a" value="productos" @checked($aplica === 'productos')> <strong>Productos específicos</strong><span class="d-block small text-muted">Solo los que elijas abajo</span></label>
                        </div>
                        <div id="bloqueProductos" style="{{ $aplica === 'productos' ? '' : 'display:none' }}">
                            @include('admin._selector_productos', ['productos' => $productos, 'seleccionados' => $seleccionados, 'divisa' => $d])
                        </div>
                        @error('productos')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                    </div>
                </div>
                @if ($editando)
                    <div class="alert alert-info small">Este cupón se usó <strong>{{ $cupon->usos_count }}</strong> vez/veces. Cambiar el valor no afecta a los pedidos ya hechos.</div>
                @endif
                <div class="d-flex justify-content-end gap-2 mb-4">
                    <a href="{{ route('admin.cupones.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editando ? 'Guardar cambios' : 'Crear cupón' }}</button>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        var tipo = document.getElementById('tipo'), unidad = document.getElementById('valorUnidad'), valor = document.getElementById('valor');
        function ajustar() { var pct = tipo.value === 'porcentaje'; unidad.textContent = pct ? '%' : @json($d); valor.max = pct ? 100 : ''; }
        tipo.addEventListener('change', ajustar); ajustar();

        var bloque = document.getElementById('bloqueProductos');
        document.querySelectorAll('input[name=aplica_a]').forEach(function (r) {
            r.addEventListener('change', function () { bloque.style.display = document.querySelector('input[name=aplica_a]:checked').value === 'productos' ? '' : 'none'; });
        });

        var codigo = document.getElementById('codigo');
        codigo.addEventListener('input', function () { codigo.value = codigo.value.toUpperCase().replace(/[^A-Z0-9_\-]/g, ''); });
        document.getElementById('generarCodigo').addEventListener('click', function () {
            var letras = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789', s = '';
            for (var i = 0; i < 8; i++) { s += letras[Math.floor(Math.random() * letras.length)]; }
            codigo.value = s; codigo.focus();
        });
    })();
</script>
@endpush
