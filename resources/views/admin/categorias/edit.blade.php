@extends('layouts.admin')

@section('content')
    <h1>Edición de la categoría: {{ $categoria->nombre }}</h1>
    <hr>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4>Modifique los campos del formulario</h4>
                </div>
                <div class="card-body">
                    <form action="{{ url('/admin/categoria/' . $categoria->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="form-group mb-3">
                            <label for="nombre">Nombre (*)</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text"><i class="bi bi-tag"></i></span>
                                <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror"
                                    value="{{ old('nombre', $categoria->nombre) }}" maxlength="255" required>
                                @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="slug">Slug (*)</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                                <input type="text" name="slug" id="slug" class="form-control @error('slug') is-invalid @enderror"
                                    value="{{ old('slug', $categoria->slug) }}" maxlength="255" required>
                                @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="descripcion">Descripción</label>
                            <textarea name="descripcion" id="descripcion" rows="3" class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $categoria->descripcion) }}</textarea>
                            @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="imagen">Foto de la categoría</label>
                            @if ($categoria->urlImagenPropia())
                                <div class="mb-2">
                                    <img src="{{ $categoria->urlImagenPropia() }}" alt="{{ $categoria->nombre }}"
                                        style="width:96px;height:96px;object-fit:cover;border-radius:12px;border:1px solid var(--ss-border)">
                                </div>
                            @endif
                            <input type="file" name="imagen" id="imagen" accept="image/*" class="form-control @error('imagen') is-invalid @enderror">
                            @error('imagen') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @if ($categoria->imagen)
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="quitar_imagen" id="quitar_imagen" value="1">
                                    <label class="form-check-label" for="quitar_imagen">Quitar la foto actual</label>
                                </div>
                            @endif
                        </div>

                        <div class="form-group mb-3">
                            <label for="producto_destacado_id">Producto del círculo de la tarjeta grande</label>
                            <select name="producto_destacado_id" id="producto_destacado_id" class="form-control @error('producto_destacado_id') is-invalid @enderror">
                                <option value="">Automático (primer producto con foto)</option>
                                @foreach ($productos as $producto)
                                    <option value="{{ $producto->id }}" @selected(old('producto_destacado_id', $categoria->producto_destacado_id) == $producto->id)>
                                        {{ $producto->nombre }} ({{ $producto->codigo }})
                                    </option>
                                @endforeach
                            </select>
                            @error('producto_destacado_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">Solo aparecen productos de esta categoría que tengan foto.</small>
                        </div>

                        <hr>
                        <a href="{{ url('/admin/categorias') }}" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Actualizar categoría</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
