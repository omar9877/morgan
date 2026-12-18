@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Categorías</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Categorías</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section portada-seccion" aria-label="Todas las categorías">
        <div class="container">
            @if ($categorias->isEmpty())
                <div class="alert alert-warning text-center">Todavía no hay categorías creadas.</div>
            @else
                <div class="destacadas__grid">
                    @foreach ($categorias as $categoria)
                        <a href="{{ route('web.categoria', $categoria->slug) }}" class="cat-card cat-card--{{ $loop->index % 3 }}">
                            <span class="cat-card__texto">
                                <span class="cat-card__nombre">{{ $categoria->nombre }}</span>
                                <span class="cat-card__desc">{{ \Illuminate\Support\Str::limit($categoria->descripcion ?: 'Mira los productos de esta categoría.', 90) }}</span>
                                <span class="cat-card__meta">
                                    {{ $categoria->productos_count == 0 ? 'Sin productos por ahora' : $categoria->productos_count . ($categoria->productos_count == 1 ? ' producto' : ' productos') }}
                                </span>
                                <span class="cat-card__ir">Explorar categoría</span>
                            </span>
                            <span class="cat-card__circulo">
                                <img src="{{ $categoria->urlTarjeta() }}" alt="" width="150" height="150" loading="lazy">
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
