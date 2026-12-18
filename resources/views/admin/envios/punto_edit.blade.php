@extends('layouts.admin')

@section('content')
    <h1>Editar punto de entrega</h1>
    <hr>
    <div class="row">
        <div class="col-lg-9">
            <div class="card">
                <div class="card-body">
                    {{-- Fotos actuales (cada una se borra con su propio formulario, fuera del formulario principal) --}}
                    @if ($punto->imagenes->isNotEmpty())
                        <label class="form-label">Fotos actuales</label>
                        <div class="d-flex flex-wrap gap-3 mb-4">
                            @foreach ($punto->imagenes as $img)
                                <div class="text-center">
                                    <a href="{{ asset('storage/' . $img->imagen) }}" target="_blank" rel="noopener">
                                        <img src="{{ asset('storage/' . $img->imagen) }}" alt="Foto" style="height:110px;width:140px;object-fit:cover;border-radius:6px;border:1px solid var(--ss-border)">
                                    </a>
                                    <form action="{{ route('admin.envios.puntos.imagen.destroy', $img->id) }}" method="POST" class="mt-1" onsubmit="return confirm('¿Eliminar esta foto?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Quitar</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('admin.envios.puntos.update', $punto->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf @method('PUT')
                        @include('admin.envios._form_punto', ['idFotos' => 'fotosEdit'])
                        <div class="mt-4">
                            <button class="btn btn-primary"><i class="bi bi-check-circle"></i> Guardar cambios</button>
                            <a href="{{ route('admin.envios.index', ['tab' => 'puntos']) }}" class="btn btn-secondary">Volver</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
