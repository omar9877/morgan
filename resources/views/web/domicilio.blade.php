@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Entregas a domicilio</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li><a href="{{ route('web.envios') }}">Lugares de envío</a></li>
                    <li class="current">Entregas a domicilio</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section">
        <div class="container" data-aos="fade-up">
            <div class="alert alert-warning">
                <i class="bi bi-cash-coin"></i>
                <strong>Tiene un costo adicional.</strong> Te llevamos el pedido hasta la puerta de tu casa u oficina; el costo depende de tu zona y <u>no está incluido</u> en el precio de los productos.
            </div>

            <div class="st-leyenda">
                <strong>Pago al recibir</strong>
                <span class="st-pago"><i class="bi bi-credit-card-2-front"></i> Tarjeta de débito o crédito: solo en las zonas marcadas</span>
                <span class="st-pago no"><i class="bi bi-qr-code"></i> QR o pago ya realizado: en todas las zonas</span>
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
                        $zonas = $tarifas->get($ciudad, collect());
                    @endphp
                    <div class="st-ciudad {{ $clase }}" id="{{ $ciudad === 'La Paz' ? 'la-paz' : 'el-alto' }}" tabindex="-1">
                        <div class="st-ciudad-cab">
                            <h2>{{ $ciudad }}</h2>
                            <span>{{ $zonas->count() }} {{ $zonas->count() === 1 ? 'zona' : 'zonas' }}</span>
                        </div>

                        @if ($zonas->isEmpty())
                            <div class="st-vacio">
                                <i class="bi bi-signpost-2 fs-3 d-block mb-1"></i>
                                Todavía no hay tarifas publicadas para {{ $ciudad }}.
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="st-tarifa">
                                    <thead><tr><th>Zona</th><th>Costo adicional</th><th>Tiempo</th></tr></thead>
                                    <tbody>
                                        @foreach ($zonas as $t)
                                            <tr>
                                                <td>
                                                    <strong>{{ $t->zona }}</strong>
                                                    @if ($t->descripcion)<small class="d-block text-muted">{{ $t->descripcion }}</small>@endif
                                                    @if ($t->acepta_tarjeta)
                                                        <span class="st-pago mt-1"><i class="bi bi-credit-card-2-front"></i> Tarjeta de débito o crédito</span>
                                                    @endif
                                                </td>
                                                <td class="costo">{{ $ajuste->divisa ?? 'Bs' }} {{ rtrim(rtrim(number_format($t->costo, 2, '.', ''), '0'), '.') }}</td>
                                                <td>{{ $t->tiempo ?: 'A coordinar' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="text-muted small mt-4">
                ¿Tu zona no está en la lista? Escríbenos y te cotizamos.
                @if ($ajuste && $ajuste->whatsappUrl())
                    <a href="{{ $ajuste->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                @endif
            </p>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <a href="{{ route('web.entrega_mano') }}" class="btn btn-outline-dark"><i class="bi bi-person-check"></i> Ver puntos de entrega en mano (sin costo adicional)</a>
                <a href="{{ route('web.envios') }}" class="btn btn-outline-secondary">Volver a lugares de envío</a>
            </div>
        </div>
    </section>
@endsection
