@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">{{ $titulo }}</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    @if ($categoriaActual)
                        <li><a href="{{ route('web.categorias') }}">Categorías</a></li>
                    @endif
                    <li class="current">{{ $titulo }}</li>
                </ol>
            </nav>
        </div>
    </div>

    <section id="best-sellers" class="best-sellers section">
        <div class="container" data-aos="fade-up">

            @if ($categoriaActual && $categoriaActual->descripcion)
                <p class="text-muted mb-4">{{ $categoriaActual->descripcion }}</p>
            @endif

            @include('web._categorias_rueda')

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                <p class="catalogo-total">{{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}</p>
                <form method="GET" class="d-flex align-items-center gap-2">
                    <label for="orden" class="small text-muted mb-0">Ordenar por</label>
                    <select name="orden" id="orden" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach (['recientes' => 'Más recientes', 'precio_asc' => 'Precio: menor a mayor', 'precio_desc' => 'Precio: mayor a menor', 'nombre' => 'Nombre (A-Z)'] as $valor => $etiqueta)
                            <option value="{{ $valor }}" @selected(request('orden', 'recientes') === $valor)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="row g-5">
                @forelse ($productos as $producto)
                    @include('web._tarjeta_producto')
                @empty
                    <div class="col-12">
                        <div class="alert alert-warning text-center" role="alert">
                            Todavía no hay productos en esta categoría.
                            <a href="{{ route('web.productos') }}" class="alert-link">Ver todos los productos</a>
                        </div>
                    </div>
                @endforelse
            </div>

            @if ($productos->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-5 flex-wrap gap-2">
                    <div class="text-muted">
                        Mostrando {{ $productos->firstItem() }} a {{ $productos->lastItem() }} de {{ $productos->total() }} productos
                    </div>
                    <div>{{ $productos->links('pagination::bootstrap-4') }}</div>
                </div>
            @endif
            <p class="text-center text-muted small mt-5 mb-0">
                ¿No encuentras algo? Mira los <a href="{{ route('web.retirados') }}">productos retirados y agotados</a>.
            </p>
        </div>
    </section>
@endsection
