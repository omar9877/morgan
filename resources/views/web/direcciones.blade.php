@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Mis direcciones</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Mis direcciones</li>
                </ol>
            </nav>
        </div>
    </div>

    <section id="account" class="account section">
        <div class="container" data-aos="fade-up" data-aos-delay="100">
            <div class="row g-4">
                <div class="col-lg-3">@include('web._menu_cliente', ['activo' => 'direcciones'])</div>

                <div class="col-lg-9">
                    <p class="text-muted small">La dirección marcada como predeterminada se llena sola en el carrito cuando vas a pagar.</p>

                    <div class="row g-3 mb-4">
                        @forelse ($direcciones as $d)
                            <div class="col-md-6">
                                <div class="cl-card h-100 {{ $d->predeterminada ? 'border-dark' : '' }}">
                                    <div class="cl-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <h6 class="mb-1"><i class="bi bi-geo-alt"></i> {{ $d->alias }}</h6>
                                            @if ($d->predeterminada)<span class="badge bg-dark">Predeterminada</span>@endif
                                        </div>
                                        <p class="small mb-1">{{ $d->departamento }}</p>
                                        <p class="small mb-1">{{ $d->direccion }}</p>
                                        @if ($d->referencia)<p class="small text-muted mb-1">Ref.: {{ $d->referencia }}</p>@endif
                                        @if ($d->telefono)<p class="small text-muted mb-2">Tel. {{ $d->telefono }}</p>@endif
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            <button class="btn btn-sm btn-outline-dark" type="button" data-bs-toggle="collapse" data-bs-target="#editar{{ $d->id }}"><i class="bi bi-pencil"></i> Editar</button>
                                            @unless ($d->predeterminada)
                                                <form method="POST" action="{{ route('web.direcciones.predeterminar', $d->id) }}">@csrf<button class="btn btn-sm btn-outline-dark">Usar por defecto</button></form>
                                            @endunless
                                            <form method="POST" action="{{ route('web.direcciones.destroy', $d->id) }}" onsubmit="return confirm('¿Eliminar esta dirección?');">@csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                                        </div>
                                        <div class="collapse mt-3" id="editar{{ $d->id }}">
                                            <form method="POST" action="{{ route('web.direcciones.update', $d->id) }}">
                                                @csrf @method('PUT')
                                                @include('web._form_direccion', ['d' => $d, 'departamentos' => $departamentos])
                                                <button class="btn btn-dark btn-sm mt-2">Guardar cambios</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12"><div class="cl-card"><div class="cl-vacio"><i class="bi bi-geo-alt"></i>Aún no guardaste ninguna dirección.</div></div></div>
                        @endforelse
                    </div>

                    @if ($direcciones->count() < $maximo)
                        <div class="cl-card">
                            <div class="cl-head"><h5>Agregar dirección</h5></div>
                            <div class="cl-body">
                                <form method="POST" action="{{ route('web.direcciones.store') }}">
                                    @csrf
                                    @include('web._form_direccion', ['d' => null, 'departamentos' => $departamentos])
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="predeterminada" value="1" id="nuevaPredeterminada" @checked(old('predeterminada'))>
                                        <label class="form-check-label" for="nuevaPredeterminada">Usar como dirección predeterminada</label>
                                    </div>
                                    <button class="btn btn-dark mt-3">Guardar dirección</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-info">Llegaste al máximo de {{ $maximo }} direcciones. Elimina alguna para agregar otra.</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
