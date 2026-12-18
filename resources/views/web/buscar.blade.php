@extends('layouts.web')

@section('content')
<section id="best-sellers" class="best-sellers section">

    <!-- Section Title -->
    <div class="container section-title" data-aos="fade-up">
        <h2>Resultado de búsqueda para: {{ $query ?? '' }}</h2>
    </div><!-- End Section Title -->

    <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row g-5">
            @if ($productos->isEmpty())
                <div class="col-12">
                    <div class="alert alert-warning text-center" role="alert">
                        No se encontraron productos disponibles que coincidan con tu búsqueda.
                    </div>
                </div>
            @else
                @foreach ($productos as $producto)
                    @include('web._tarjeta_producto')
                @endforeach

                @if ($productos->hasPages())
                    <div class="d-flex justify-content-between align-items-center mt-4 px-3">
                        <div class="text-muted">
                            Mostrando {{ $productos->firstItem() }} a {{ $productos->lastItem() }} de
                            {{ $productos->total() }} productos
                        </div>
                        <div>
                            {{ $productos->appends(request()->except('page'))->links('pagination::bootstrap-4') }}
                        </div>
                    </div>
                @endif
            @endif
        </div>

        {{-- Lo agotado o retirado que coincide con la búsqueda --}}
        @if (! empty($retirados) && $retirados->isNotEmpty())
            <div class="mt-5 pt-4 border-top">
                <h3 class="h4 mb-1">Productos retirados y agotados</h3>
                <p class="text-muted small mb-4">Coinciden con tu búsqueda, pero ya no se pueden comprar.</p>
                <div class="row g-5">
                    @foreach ($retirados as $producto)
                        @include('web._tarjeta_retirado')
                    @endforeach
                </div>
                <div class="mt-3"><a href="{{ route('web.retirados', ['q' => $query]) }}">Ver todos los retirados y agotados</a></div>
            </div>
        @endif

    </div>

</section>
@endsection
