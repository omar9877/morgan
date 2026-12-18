    {{-- 7 · Nuevos productos: últimas incorporaciones según su fecha de creación --}}
    @if ($nuevos->isNotEmpty())
        <section id="nuevos" class="portada-seccion best-sellers section" aria-labelledby="titulo-nuevos">
            <div class="container-fluid container-xl">
                <div class="seccion-cab">
                    <h2 id="titulo-nuevos">Nuevos productos</h2>
                    <a href="{{ route('web.productos') }}" class="seccion-enlace">Ver todos los productos</a>
                </div>
                <div class="row g-4">
                    @foreach ($nuevos->take(4) as $producto)
                        @include('web._tarjeta_producto')
                    @endforeach
                </div>
            </div>
        </section>
    @endif
