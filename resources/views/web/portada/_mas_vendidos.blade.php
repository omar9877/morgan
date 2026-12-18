    {{-- 6 · Los más vendidos: solo con ventas reales de los últimos 90 días --}}
    @if ($masVendidos->isNotEmpty())
        <section id="mas-vendidos" class="portada-seccion best-sellers section" aria-labelledby="titulo-vendidos">
            <div class="container-fluid container-xl">
                <div class="seccion-cab">
                    <h2 id="titulo-vendidos">Los más vendidos</h2>
                    <a href="{{ route('web.productos') }}" class="seccion-enlace">Ver todos los productos</a>
                </div>
                <div class="row g-4">
                    @foreach ($masVendidos->take(4) as $producto)
                        @include('web._tarjeta_producto', ['masVendido' => true])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
