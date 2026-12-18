    {{-- 1 · Portada principal: texto + hasta 3 productos reales (ofertas, más vendidos o nuevos, en ese orden) --}}
    <section class="portada-hero" aria-labelledby="titulo-portada">
        <div class="container-fluid container-xl">
            <div class="portada-hero__grid {{ $heroProductos->isEmpty() ? 'sin-fotos' : '' }}">
                <div class="portada-hero__texto">
                    <h1 id="titulo-portada">Repuestos y accesorios para tu moto</h1>
                    <p class="portada-hero__lead">
                        {{ $descripcionTienda !== '' ? \Illuminate\Support\Str::limit($descripcionTienda, 170) : 'Artículos de alta gama para motociclistas, desde repuestos hasta accesorios.' }}
                    </p>
                    <a href="{{ route('web.productos') }}" class="btn-portada btn-portada--primario">Comprar ahora</a>
                </div>

                @if ($heroProductos->isNotEmpty())
                    <div class="portada-hero__franjas" style="--n: {{ $heroProductos->count() }}">
                        @foreach ($heroProductos as $destacado)
                            @php $infoDestacado = $destacado->precioInfo(); @endphp
                            <a href="{{ url('/producto/' . $destacado->id) }}" class="franja" style="--i: {{ $loop->index }}">
                                <span class="franja__marco">
                                    <img src="{{ $destacado->urlImagen() }}" alt="{{ $destacado->nombre }}"
                                        @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                                </span>
                                <span class="franja__pie">
                                    <span class="franja__nombre">{{ $destacado->nombre }}</span>
                                    <span class="franja__precio">{{ $divisa }} {{ \App\Support\Dinero::formato($infoDestacado['final']) }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
