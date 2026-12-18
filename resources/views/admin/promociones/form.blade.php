@extends('layouts.admin')

@section('titulo', $promocion->exists ? 'Editar promoción' : 'Nueva promoción')

@section('content')
    @php
        $d = $ajuste->divisa ?? '';
        $editando = $promocion->exists;
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">{{ $editando ? 'Editar promoción' : 'Nueva promoción' }}</h2>
        <a href="{{ route('admin.promociones.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <form action="{{ $editando ? route('admin.promociones.update', $promocion->id) : route('admin.promociones.store') }}" method="POST" novalidate>
        @csrf
        @if ($editando) @method('PUT') @endif

        <div class="row">
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header"><h4>Datos de la oferta</h4></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="nombre">Nombre</label>
                            <input type="text" id="nombre" name="nombre" maxlength="120" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre', $promocion->nombre) }}" placeholder="Ej: Black Friday motos" required>
                            @error('nombre')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Se muestra en la tienda como</label>
                            <div class="d-flex gap-2">
                                @foreach (['descuento' => ['Descuento', 'bi-tag-fill', 'Etiqueta terracota con el %'], 'promocion' => ['Promoción', 'bi-stars', 'Etiqueta azul con el nombre']] as $v => [$et, $ic, $ayuda])
                                    <label class="flex-fill border rounded-4 p-2 px-3" style="cursor:pointer">
                                        <input type="radio" class="form-check-input me-1" name="clase" value="{{ $v }}" @checked(old('clase', $promocion->clase) === $v)>
                                        <strong><i class="bi {{ $ic }}"></i> {{ $et }}</strong><span class="d-block small text-muted">{{ $ayuda }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="descripcion">Descripción <span class="text-muted fw-normal">(opcional, se ve en el detalle del producto)</span></label>
                            <input type="text" id="descripcion" name="descripcion" maxlength="255" class="form-control" value="{{ old('descripcion', $promocion->descripcion) }}">
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="tipo">Tipo de descuento</label>
                                <select id="tipo" name="tipo" class="form-select">
                                    @foreach (\App\Models\Promocion::TIPOS as $v => $et)<option value="{{ $v }}" @selected(old('tipo', $promocion->tipo) === $v)>{{ $et }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="valor"><span id="valorEtiqueta">Valor</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0.01" id="valor" name="valor" class="form-control @error('valor') is-invalid @enderror" value="{{ old('valor', $promocion->valor ? rtrim(rtrim(number_format((float) $promocion->valor, 2, '.', ''), '0'), '.') : '') }}" required>
                                    <span class="input-group-text" id="valorUnidad">%</span>
                                </div>
                                @error('valor')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="fecha_inicio">Empieza</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control @error('fecha_inicio') is-invalid @enderror" value="{{ old('fecha_inicio', optional($promocion->fecha_inicio)->toDateString()) }}" required>
                                @error('fecha_inicio')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="fecha_fin">Termina <span class="text-muted fw-normal">(opcional)</span></label>
                                <input type="date" id="fecha_fin" name="fecha_fin" class="form-control @error('fecha_fin') is-invalid @enderror" value="{{ old('fecha_fin', optional($promocion->fecha_fin)->toDateString()) }}">
                                @error('fecha_fin')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="activa" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="activa" name="activa" value="1" @checked(old('activa', $promocion->activa))>
                            <label class="form-check-label" for="activa">Activa (visible en la tienda dentro de las fechas)</label>
                        </div>
                        <div class="alert alert-info small mb-0">Si un producto está en varias ofertas a la vez, la tienda le aplica la que deja el <strong>precio más bajo</strong>. Los descuentos no se suman entre sí.</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4>Productos que participan</h4>
                        <span class="small text-muted">Elige al menos uno</span>
                    </div>
                    <div class="card-body">
                        @include('admin._selector_productos', ['productos' => $productos, 'seleccionados' => $seleccionados, 'divisa' => $d])
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mb-4">
                    <a href="{{ route('admin.promociones.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editando ? 'Guardar cambios' : 'Crear promoción' }}</button>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        var tipo = document.getElementById('tipo'), unidad = document.getElementById('valorUnidad'), valor = document.getElementById('valor');
        function ajustar() {
            var pct = tipo.value === 'porcentaje';
            unidad.textContent = pct ? '%' : @json($d);
            document.getElementById('valorEtiqueta').textContent = pct ? 'Porcentaje de descuento' : 'Importe a descontar';
            valor.max = pct ? 95 : '';
        }
        tipo.addEventListener('change', ajustar); ajustar();
    })();
</script>
@endpush
