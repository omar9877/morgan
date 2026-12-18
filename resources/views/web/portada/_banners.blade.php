{{-- Banners promocionales administrados desde el panel. Si no hay ninguno vigente, se muestra el encabezado con productos. --}}
@if ($banners->isEmpty())
    @include('web.portada._hero')
@else
    <section class="banner-carrusel" aria-label="Promociones">
        <h1 class="visually-hidden">{{ $ajuste->nombre }}</h1>
        <div id="carruselBanners" class="carousel slide" data-bs-ride="carousel">
            @if ($banners->count() > 1)
                <div class="carousel-indicators">
                    @foreach ($banners as $banner)
                        <button type="button" data-bs-target="#carruselBanners" data-bs-slide-to="{{ $loop->index }}"
                            class="{{ $loop->first ? 'active' : '' }}" @if ($loop->first) aria-current="true" @endif
                            aria-label="Banner {{ $loop->iteration }}"></button>
                    @endforeach
                </div>
            @endif
            <div class="carousel-inner">
                @foreach ($banners as $banner)
                    @php
                        $destino = $banner->urlEnlace();
                        $hayBoton = filled($banner->texto_boton) && $destino;
                        $hayTexto = filled($banner->titulo) || filled($banner->descripcion) || $hayBoton;
                        // Color del botón: por ocasión (Black Friday, Navidad, Súper oferta…) según el texto del banner.
                        // Si algún día se agrega un campo "color_boton" al banner, ese valor tiene prioridad.
                        $colorElegido = array_key_exists('color_boton', $banner->getAttributes()) ? $banner->getAttributes()['color_boton'] : null;
                        [$varianteAuto] = \App\Support\TemaOcasion::para($banner->titulo . ' ' . $banner->texto_boton . ' ' . $banner->descripcion, 'dorado');
                        $varianteBoton = in_array($colorElegido, \App\Support\TemaOcasion::VARIANTES, true) ? $colorElegido : $varianteAuto;
                    @endphp
                    <div class="carousel-item {{ $loop->first ? 'active' : '' }}" data-bs-interval="{{ $banner->duracion_segundos * 1000 }}">
                        <picture>
                            @if ($banner->urlMovil())
                                <source media="(max-width: 767.98px)" srcset="{{ $banner->urlMovil() }}">
                            @endif
                            <img src="{{ $banner->urlEscritorio() }}" alt="{{ $banner->titulo ?: 'Promoción' }}"
                                class="banner-img {{ $banner->urlMovil() ? '' : 'banner-img--sin-movil' }}"
                                @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                        </picture>
                        @if ($hayTexto)
                            <div class="banner-texto">
                                <div class="container-fluid container-xl">
                                    @if (filled($banner->titulo)) <p class="banner-texto__titulo">{{ $banner->titulo }}</p> @endif
                                    @if (filled($banner->descripcion)) <p class="banner-texto__desc">{{ $banner->descripcion }}</p> @endif
                                    @if ($hayBoton) <a href="{{ $destino }}" class="btn-portada btn-portada--claro btn-portada--tema-{{ $varianteBoton }}">{{ $banner->texto_boton }}</a> @endif
                                </div>
                            </div>
                        @endif
                        @if ($destino && ! $hayBoton)
                            <a href="{{ $destino }}" class="stretched-link" aria-label="{{ $banner->titulo ?: 'Ver promoción' }}"></a>
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($banners->count() > 1)
                <button class="carousel-control-prev" type="button" data-bs-target="#carruselBanners" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Anterior</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carruselBanners" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Siguiente</span>
                </button>
            @endif
        </div>
    </section>
@endif
