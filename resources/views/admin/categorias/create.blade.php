@extends('layouts.admin')

@section('content')
    <h1>Creación de una nueva categoría</h1>
    <hr>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4>Llene los campos del formulario</h4>
                </div>
                <div class="card-body">
                    <form action="{{ url('/admin/categorias/create') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="form-group mb-3">
                            <label for="nombre">Nombre (*)</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text"><i class="bi bi-tag"></i></span>
                                <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror"
                                    value="{{ old('nombre') }}" placeholder="Ej: Audífonos" maxlength="255" required>
                                @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="slug">Slug (*) <small class="text-muted">(se usa en el enlace de la tienda)</small></label>
                            <div class="input-group has-validation">
                                <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                                <input type="text" name="slug" id="slug" class="form-control @error('slug') is-invalid @enderror"
                                    value="{{ old('slug') }}" placeholder="ej: audifonos" maxlength="255" required>
                                @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="descripcion">Descripción</label>
                            <textarea name="descripcion" id="descripcion" rows="3" class="form-control @error('descripcion') is-invalid @enderror"
                                placeholder="Descripción de la categoría">{{ old('descripcion') }}</textarea>
                            @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="imagen">Foto de la categoría <small class="text-muted">(opcional)</small></label>
                            <input type="file" name="imagen" id="imagen" accept="image/*" class="form-control @error('imagen') is-invalid @enderror">
                            @error('imagen') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <hr>
                        <a href="{{ url('/admin/categorias') }}" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar categoría</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // El slug se sugiere a partir del nombre, hasta que se escriba uno a mano
        (function () {
            var nombre = document.getElementById('nombre');
            var slug = document.getElementById('slug');
            var manual = slug.value !== '';
            slug.addEventListener('input', function () { manual = slug.value !== ''; });
            nombre.addEventListener('input', function () {
                if (manual) return;
                slug.value = nombre.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            });
        })();
    </script>
@endsection
