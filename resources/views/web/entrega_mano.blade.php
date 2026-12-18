@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Entrega en mano</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li><a href="{{ route('web.envios') }}">Lugares de envío</a></li>
                    <li class="current">Entrega en mano</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section">
        <div class="container" data-aos="fade-up">
            <p class="lead text-center mb-2">Puntos de entrega personal en La Paz y El Alto</p>
            <p class="text-center text-muted mb-4">
                Elige el punto más cercano a ti y coordina el día y la hora con nosotros.
                @if ($ajuste && $ajuste->whatsappUrl())
                    <a href="{{ $ajuste->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp"></i> Coordinar por WhatsApp</a>
                @endif
            </p>

            {{-- Cómo se paga al recibir --}}
            <div class="st-leyenda">
                <strong>Pago al recibir</strong>
                <span class="st-pago"><i class="bi bi-credit-card-2-front"></i> Tarjeta de débito o crédito: solo en los puntos marcados</span>
                <span class="st-pago no"><i class="bi bi-qr-code"></i> QR o pago ya realizado: en todos los puntos</span>
            </div>

            <nav class="st-saltos" aria-label="Ir a una ciudad">
                <span class="st-saltos__titulo">Ir a:</span>
                @foreach (['La Paz' => ['la-paz', ''], 'El Alto' => ['el-alto', 'el-alto']] as $ciudadSalto => [$anclaSalto, $claseSalto])
                    <a href="#{{ $anclaSalto }}" class="st-salto {{ $claseSalto }}"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> {{ $ciudadSalto }} <i class="bi bi-arrow-down-short" aria-hidden="true"></i></a>
                @endforeach
            </nav>

            <div class="st-ciudades">
                @foreach (['La Paz' => '', 'El Alto' => 'el-alto'] as $ciudad => $clase)
                    @php
                        $zonas = $puntos->get($ciudad, collect());
                        $total = $zonas->sum(fn ($lugares) => $lugares->count());
                    @endphp
                    <div class="st-ciudad {{ $clase }}" id="{{ $ciudad === 'La Paz' ? 'la-paz' : 'el-alto' }}" tabindex="-1">
                        <div class="st-ciudad-cab">
                            <h2>{{ $ciudad }}</h2>
                            <span>{{ $total }} {{ $total === 1 ? 'punto' : 'puntos' }}</span>
                        </div>

                        @forelse ($zonas as $zona => $lugares)
                            <h3 class="st-zona">Zona {{ $zona }}</h3>

                            @foreach ($lugares as $punto)
                                <article class="st-lugar">
                                    @if ($punto->imagenes->isNotEmpty())
                                        <div class="fotos fotos-auto" data-carrusel data-intervalo="3000" role="region" aria-roledescription="carrusel" aria-label="Fotos de {{ $punto->nombre }}">
                                            @foreach ($punto->imagenes as $img)
                                                <a href="{{ asset('storage/' . $img->imagen) }}" target="_blank" rel="noopener">
                                                    <img src="{{ asset('storage/' . $img->imagen) }}" alt="Foto de {{ $punto->nombre }}" loading="lazy">
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="cuerpo">
                                        <h3>{{ $punto->nombre }}</h3>
                                        <p><i class="bi bi-geo-alt"></i> {{ $punto->direccion }}</p>
                                        @if ($punto->referencia)<p class="text-muted small"><i class="bi bi-signpost"></i> {{ $punto->referencia }}</p>@endif
                                        @if ($punto->horario)<p class="small"><i class="bi bi-clock"></i> {{ $punto->horario }}</p>@endif
                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                            @if ($punto->acepta_tarjeta)
                                                <span class="st-pago"><i class="bi bi-credit-card-2-front"></i> Pago con tarjeta de débito o crédito</span>
                                            @else
                                                <span class="st-pago no"><i class="bi bi-credit-card-2-front"></i> Sin pago con tarjeta aquí</span>
                                            @endif
                                            @if ($punto->maps_url)
                                                <a href="{{ $punto->maps_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-dark btn-sm ms-auto">
                                                    <i class="bi bi-map"></i> Ver en Google Maps
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        @empty
                            <div class="st-vacio">
                                <i class="bi bi-geo-alt fs-3 d-block mb-1"></i>
                                Todavía no hay puntos de entrega en {{ $ciudad }}.
                                @if ($ajuste && $ajuste->whatsappUrl())
                                    <a href="{{ $ajuste->whatsappUrl() }}" target="_blank" rel="noopener noreferrer">Escríbenos y coordinamos contigo.</a>
                                @endif
                            </div>
                        @endforelse
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap gap-2 mt-5">
                <a href="{{ route('web.domicilio') }}" class="btn btn-outline-dark"><i class="bi bi-house-door"></i> Prefiero entrega a domicilio</a>
                <a href="{{ route('web.envios') }}" class="btn btn-outline-secondary">Volver a lugares de envío</a>
            </div>
        </div>
    </section>
@endsection
