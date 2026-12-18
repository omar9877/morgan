@php
    $formato = fn ($f) => $f ? $f->format('Y-m-d\TH:i') : '';
    $tipoActual = old('enlace_tipo', $banner->enlace_tipo ?: 'ninguno');
    $valorActual = old('enlace_valor', $banner->enlace_valor);
@endphp
@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label for="titulo" class="form-label">Título</label>
        <input type="text" name="titulo" id="titulo" class="form-control" maxlength="255" value="{{ old('titulo', $banner->titulo) }}" placeholder="Ej.: Audífonos con descuento">
        @error('titulo') <small class="text-danger">{{ $message }}</small> @enderror
    </div>
    <div class="col-md-6">
        <label for="texto_boton" class="form-label">Texto del botón</label>
        <input type="text" name="texto_boton" id="texto_boton" class="form-control" maxlength="60" value="{{ old('texto_boton', $banner->texto_boton) }}" placeholder="Ej.: Ver ofertas">
        <small class="text-muted d-block mt-1">El color del botón cambia solo según la ocasión que escribas en el título, el botón o la descripción: <strong>Black Friday</strong> (negro), <strong>Navidad</strong> (verde), <strong>Súper oferta</strong> o <strong>Liquidación</strong> (vino), <strong>Día de la madre</strong> (claro), <strong>Aniversario</strong> (dorado). Sin ocasión, el botón es dorado.</small>
        <small class="text-muted">El botón solo aparece si hay texto y un enlace.</small>
        @error('texto_boton') <br><small class="text-danger">{{ $message }}</small> @enderror
    </div>
    <div class="col-12">
        <label for="descripcion" class="form-label">Descripción</label>
        <textarea name="descripcion" id="descripcion" rows="2" maxlength="500" class="form-control">{{ old('descripcion', $banner->descripcion) }}</textarea>
        @error('descripcion') <small class="text-danger">{{ $message }}</small> @enderror
    </div>

    <div class="col-md-4">
        <label for="enlace_tipo" class="form-label">El banner lleva a</label>
        <select name="enlace_tipo" id="enlace_tipo" class="form-select">
            @foreach (\App\Models\Banner::TIPOS_ENLACE as $clave => $texto)
                <option value="{{ $clave }}" @selected($tipoActual === $clave)>{{ $texto }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-8">
        <label class="form-label">Destino</label>
        <select name="enlace_valor" class="form-select" data-tipo="producto">
            @foreach ($productos as $p)
                <option value="{{ $p->id }}" @selected((string) $valorActual === (string) $p->id)>{{ $p->nombre }}{{ $p->codigo ? ' (' . $p->codigo . ')' : '' }}</option>
            @endforeach
        </select>
        <select name="enlace_valor" class="form-select" data-tipo="categoria">
            @foreach ($categorias as $c)
                <option value="{{ $c->id }}" @selected((string) $valorActual === (string) $c->id)>{{ $c->nombre }}</option>
            @endforeach
        </select>
        <input type="url" name="enlace_valor" class="form-control" data-tipo="url" placeholder="https://..." value="{{ $tipoActual === 'url' ? $valorActual : '' }}">
        <div class="form-control-plaintext text-muted" data-tipo="ninguno descuentos promociones">No hace falta elegir un destino.</div>
        @error('enlace_valor') <small class="text-danger">{{ $message }}</small> @enderror
    </div>

    <div class="col-md-6">
        <label for="imagen_escritorio" class="form-label">Imagen para computadora {{ $banner->exists ? '' : '(*)' }}</label>
        @if ($banner->exists)
            <div class="mb-2"><img src="{{ $banner->urlEscritorio() }}" alt="Imagen actual" id="prev-escritorio" style="max-width:100%;max-height:120px;border-radius:8px;border:1px solid var(--ss-border)"></div>
        @else
            <div class="mb-2"><img src="{{ asset('img/sin-foto.svg') }}" alt="" id="prev-escritorio" style="max-width:100%;max-height:120px;border-radius:8px;border:1px solid var(--ss-border)"></div>
        @endif
        <input type="file" name="imagen_escritorio" id="imagen_escritorio" class="form-control" accept="image/*" data-max-lado="1920">
        <small class="text-muted">Horizontal, recomendado 1920×720 px. Cualquier formato y tamaño: se ajusta solo.</small>
        @error('imagen_escritorio') <br><small class="text-danger">{{ $message }}</small> @enderror
    </div>
    <div class="col-md-6">
        <label for="imagen_movil" class="form-label">Imagen para celular (opcional)</label>
        @if ($banner->imagen_movil)
            <div class="mb-2"><img src="{{ $banner->urlMovil() }}" alt="Imagen actual para celular" id="prev-movil" style="max-height:120px;border-radius:8px;border:1px solid var(--ss-border)"></div>
        @else
            <div class="mb-2"><img src="{{ asset('img/sin-foto.svg') }}" alt="" id="prev-movil" style="max-height:120px;border-radius:8px;border:1px solid var(--ss-border)"></div>
        @endif
        <input type="file" name="imagen_movil" id="imagen_movil" class="form-control" accept="image/*" data-max-lado="1350">
        <small class="text-muted">Vertical, recomendado 1080×1350 px. Cualquier formato y tamaño: se ajusta solo. Sin ella, en celular se usa la de computadora recortada.</small>
        @error('imagen_movil') <br><small class="text-danger">{{ $message }}</small> @enderror
        @if ($banner->imagen_movil)
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="quitar_imagen_movil" id="quitar_imagen_movil" value="1">
                <label class="form-check-label" for="quitar_imagen_movil">Quitar la imagen de celular</label>
            </div>
        @endif
    </div>

    <div class="col-md-4">
        <label for="duracion_segundos" class="form-label">Duración en pantalla (segundos)</label>
        <input type="number" name="duracion_segundos" id="duracion_segundos" min="2" max="60" class="form-control" value="{{ old('duracion_segundos', $banner->duracion_segundos) }}" required>
        @error('duracion_segundos') <small class="text-danger">{{ $message }}</small> @enderror
    </div>
    <div class="col-md-4">
        <label for="publicar_desde" class="form-label">Publicar desde (opcional)</label>
        <input type="datetime-local" name="publicar_desde" id="publicar_desde" class="form-control" value="{{ old('publicar_desde', $formato($banner->publicar_desde)) }}">
        @error('publicar_desde') <small class="text-danger">{{ $message }}</small> @enderror
    </div>
    <div class="col-md-4">
        <label for="publicar_hasta" class="form-label">Publicar hasta (opcional)</label>
        <input type="datetime-local" name="publicar_hasta" id="publicar_hasta" class="form-control" value="{{ old('publicar_hasta', $formato($banner->publicar_hasta)) }}">
        @error('publicar_hasta') <small class="text-danger">{{ $message }}</small> @enderror
    </div>
    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="activo" id="activo" value="1" @checked(old('activo', $banner->activo))>
            <label class="form-check-label" for="activo">Banner activo</label>
        </div>
    </div>
</div>

<div class="mt-4">
    <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary">Cancelar</a>
    <button type="submit" class="btn btn-primary">Guardar banner</button>
</div>

<script>
    (function () {
        var tipo = document.getElementById('enlace_tipo');
        var controles = document.querySelectorAll('[data-tipo]');
        function actualizar() {
            controles.forEach(function (c) {
                var activo = c.dataset.tipo.split(' ').indexOf(tipo.value) !== -1;
                c.style.display = activo ? '' : 'none';
                // Solo el control visible se envía como "enlace_valor"
                if (c.name) c.disabled = !activo;
            });
        }
        tipo.addEventListener('change', actualizar);
        actualizar();

        [['imagen_escritorio', 'prev-escritorio'], ['imagen_movil', 'prev-movil']].forEach(function (par) {
            var campo = document.getElementById(par[0]), vista = document.getElementById(par[1]);
            if (campo && vista) campo.addEventListener('change', function () {
                if (campo.files && campo.files[0]) vista.src = URL.createObjectURL(campo.files[0]);
            });
        });
    })();
</script>
