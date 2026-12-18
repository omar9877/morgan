    {{-- 5 · Productos en oferta (sistema actual de promociones; se oculta si no hay ninguna vigente) --}}
    @if ($ofertas->isNotEmpty())
        <section id="ofertas" class="portada-seccion best-sellers section" aria-labelledby="titulo-ofertas">
            <div class="container-fluid container-xl">
                <div class="seccion-cab">
                    <h2 id="titulo-ofertas">Nuestros productos en oferta</h2>
                    <div class="seccion-cab__enlaces">
                        <a href="{{ route('web.descuentos') }}" class="seccion-enlace">Ver descuentos</a>
                        <a href="{{ route('web.promociones') }}" class="seccion-enlace">Ver promociones</a>
                    </div>
                </div>
                <div class="row g-4">
                    @foreach ($ofertas->take(4) as $producto)
                        @include('web._tarjeta_producto')
                    @endforeach
                </div>
            </div>
        </section>
    @endif
