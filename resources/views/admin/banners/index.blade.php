@extends('layouts.admin')

@section('content')
    <h1>Banners de la portada</h1>
    <hr>

    <div class="card">
        <div class="card-header">
            <h4>Carrusel principal
                <a href="{{ route('admin.banners.create') }}" style="float:right" class="btn btn-primary"><i class="bi bi-plus"></i> Nuevo banner</a>
            </h4>
        </div>
        <div class="card-body">
            @if ($banners->isEmpty())
                <div class="alert alert-info mb-0">
                    Todavía no hay banners. Mientras no haya ninguno vigente, la portada muestra el encabezado con productos de la tienda.
                    <a href="{{ route('admin.banners.create') }}">Crea el primero.</a>
                </div>
            @else
                <p class="text-muted">Arrastra los banners o usa las flechas para cambiar el orden y pulsa <strong>Guardar orden</strong>.</p>

                <form action="{{ route('admin.banners.orden') }}" method="POST">
                    @csrf
                    <ul data-ordenable class="d-grid gap-2">
                        @foreach ($banners as $banner)
                            @php
                                if (! $banner->activo) { $estado = ['Desactivado', 'secondary']; }
                                elseif ($banner->publicar_desde && $banner->publicar_desde->isFuture()) { $estado = ['Programado', 'info']; }
                                elseif ($banner->publicar_hasta && $banner->publicar_hasta->isPast()) { $estado = ['Vencido', 'warning']; }
                                else { $estado = ['Vigente', 'success']; }
                            @endphp
                            <li draggable="true" class="border rounded p-2 d-flex align-items-center gap-3 flex-wrap bg-white">
                                <input type="hidden" name="orden[]" value="{{ $banner->id }}">
                                <span class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary" data-mover="subir" aria-label="Subir"><i class="bi bi-arrow-up"></i></button>
                                    <button type="button" class="btn btn-outline-secondary" data-mover="bajar" aria-label="Bajar"><i class="bi bi-arrow-down"></i></button>
                                </span>
                                <img src="{{ $banner->urlEscritorio() }}" alt="" loading="lazy" draggable="false"
                                    style="width:150px;height:56px;object-fit:cover;border-radius:8px;border:1px solid var(--ss-border)">
                                <div class="flex-grow-1" style="min-width:180px">
                                    <strong>{{ $banner->titulo ?: 'Sin título' }}</strong>
                                    <span class="badge bg-{{ $estado[1] }}">{{ $estado[0] }}</span>
                                    <div class="small text-muted">
                                        {{ $banner->duracion_segundos }} s
                                        · {{ \App\Models\Banner::TIPOS_ENLACE[$banner->enlace_tipo] ?? 'Sin enlace' }}
                                        @if ($banner->imagen_movil) · con imagen para celular @endif
                                        @if ($banner->publicar_desde) · desde {{ $banner->publicar_desde->format('d/m/Y H:i') }} @endif
                                        @if ($banner->publicar_hasta) · hasta {{ $banner->publicar_hasta->format('d/m/Y H:i') }} @endif
                                    </div>
                                </div>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.banners.edit', $banner->id) }}" class="btn btn-success"><i class="bi bi-pencil"></i> Editar</a>
                                    <button type="submit" form="alternar-{{ $banner->id }}" class="btn btn-warning">
                                        <i class="bi bi-toggle-{{ $banner->activo ? 'on' : 'off' }}"></i> {{ $banner->activo ? 'Desactivar' : 'Activar' }}
                                    </button>
                                    <button type="submit" form="eliminar-{{ $banner->id }}" class="btn btn-danger"><i class="bi bi-trash"></i> Eliminar</button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-save"></i> Guardar orden</button>
                </form>

                {{-- Formularios de cada banner fuera del formulario de orden (no se pueden anidar) --}}
                @foreach ($banners as $banner)
                    <form id="alternar-{{ $banner->id }}" action="{{ route('admin.banners.alternar', $banner->id) }}" method="POST" class="d-none">@csrf</form>
                    <form id="eliminar-{{ $banner->id }}" action="{{ route('admin.banners.destroy', $banner->id) }}" method="POST" class="d-none"
                        onsubmit="return confirm('¿Eliminar este banner y sus imágenes?')">@csrf @method('DELETE')</form>
                @endforeach
            @endif
        </div>
    </div>

    @include('admin.portada._ordenable')
@endsection
