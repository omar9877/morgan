{{-- Gestor de fotografías (acerca / redes). Variables: $tipo, $fotos, $titulo, $conEnlace --}}
<div class="card"><div class="card-body">
    <h5>{{ $titulo }}</h5>

    <form action="{{ route('admin.portada.fotos.store') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end mb-4">
        @csrf
        <input type="hidden" name="tipo" value="{{ $tipo }}">
        <div class="col-md-5">
            <label class="form-label" for="imagenes-{{ $tipo }}">Agregar fotografías</label>
            <input type="file" name="imagenes[]" id="imagenes-{{ $tipo }}" class="form-control" multiple accept="image/*" data-max-lado="1600" required>
            <small class="text-muted">Cualquier formato y tamaño: cada foto se ajusta sola.</small>
        </div>
        @if ($conEnlace)
            <div class="col-md-5">
                <label class="form-label" for="enlace-{{ $tipo }}">Enlace de la publicación (opcional)</label>
                <input type="url" name="enlace" id="enlace-{{ $tipo }}" class="form-control" placeholder="https://...">
            </div>
        @endif
        <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-upload"></i> Subir</button></div>
    </form>
    @if ($errors->has('imagenes') || $errors->has('imagenes.*') || $errors->has('enlace'))
        <div class="text-danger mb-3">{{ $errors->first('imagenes') ?: $errors->first('imagenes.*') ?: $errors->first('enlace') }}</div>
    @endif

    @if ($fotos->isEmpty())
        <p class="text-muted mb-0">Todavía no hay fotografías.</p>
    @else
        <form action="{{ route('admin.portada.fotos.orden', $tipo) }}" method="POST">
            @csrf
            <ul data-ordenable class="d-grid gap-2">
                @foreach ($fotos as $foto)
                    <li draggable="true" class="border rounded p-2 d-flex align-items-center gap-3 flex-wrap bg-white">
                        <input type="hidden" name="orden[]" value="{{ $foto->id }}">
                        <span class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary" data-mover="subir" aria-label="Subir"><i class="bi bi-arrow-up"></i></button>
                            <button type="button" class="btn btn-outline-secondary" data-mover="bajar" aria-label="Bajar"><i class="bi bi-arrow-down"></i></button>
                        </span>
                        <img src="{{ $foto->url() }}" alt="" loading="lazy" draggable="false" style="width:88px;height:66px;object-fit:cover;border-radius:8px;border:1px solid var(--ss-border)">
                        <div class="flex-grow-1 small text-muted" style="min-width:160px">{{ $foto->enlace ?: 'Sin enlace' }}</div>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="file" name="imagen" form="reemplazar-{{ $foto->id }}" accept="image/*" data-max-lado="1600" class="form-control form-control-sm" style="max-width:210px" aria-label="Reemplazar fotografía">
                            <button type="submit" form="reemplazar-{{ $foto->id }}" class="btn btn-sm btn-warning">Reemplazar</button>
                            <button type="submit" form="borrar-{{ $foto->id }}" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                        </div>
                    </li>
                @endforeach
            </ul>
            <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-save"></i> Guardar orden</button>
        </form>

        @foreach ($fotos as $foto)
            <form id="reemplazar-{{ $foto->id }}" action="{{ route('admin.portada.fotos.reemplazar', $foto->id) }}" method="POST" enctype="multipart/form-data" class="d-none">@csrf</form>
            <form id="borrar-{{ $foto->id }}" action="{{ route('admin.portada.fotos.destroy', $foto->id) }}" method="POST" class="d-none" onsubmit="return confirm('¿Eliminar esta fotografía?')">@csrf @method('DELETE')</form>
        @endforeach
    @endif
</div></div>
