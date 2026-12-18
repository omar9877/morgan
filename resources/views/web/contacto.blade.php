@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Contáctanos</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Contáctanos</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section">
        <div class="container" data-aos="fade-up">
            <div class="row g-5">
                <div class="col-lg-7">
                    <h3>¿A qué nos dedicamos?</h3>
                    <p>
                        En <strong>{{ $ajuste->nombre }}</strong> nos dedicamos a la venta de audífonos y celulares de segunda mano.
                        {{ $ajuste->descripcion }}
                    </p>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Audífonos de distintas marcas, probados y listos para usar.</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Celulares de segunda mano revisados, con garantía de funcionamiento.</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Envíos a todo Bolivia por encomienda.</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Pago con PayPal o con QR desde tu banco.</li>
                    </ul>
                    <a href="{{ route('web.envios') }}" class="btn btn-outline-dark me-2">Lugares de envío</a>
                    <a href="{{ route('web.como_comprar') }}" class="btn btn-outline-dark">Cómo comprar</a>
                </div>

                <div class="col-lg-5">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h4 class="mb-4">Datos de contacto</h4>

                            <p class="mb-3"><i class="bi bi-geo-alt fs-5 me-2"></i><strong>Ubicación</strong><br>
                                <span class="ms-4 d-inline-block">{{ $ajuste->sucursal }}<br>{{ $ajuste->direccion }}</span>
                            </p>
                            <p class="mb-3"><i class="bi bi-telephone fs-5 me-2"></i><strong>Teléfono</strong><br>
                                <span class="ms-4 d-inline-block">{{ $ajuste->telefono }}</span>
                            </p>
                            <p class="mb-3"><i class="bi bi-envelope fs-5 me-2"></i><strong>Correo</strong><br>
                                <span class="ms-4 d-inline-block"><a href="mailto:{{ $ajuste->email }}">{{ $ajuste->email }}</a></span>
                            </p>
                            @if ($ajuste->pagina_web)
                                <p class="mb-3"><i class="bi bi-globe fs-5 me-2"></i><strong>Página web</strong><br>
                                    <span class="ms-4 d-inline-block"><a href="{{ $ajuste->pagina_web }}" target="_blank" rel="noopener noreferrer">{{ $ajuste->pagina_web }}</a></span>
                                </p>
                            @endif

                            @if ($ajuste->whatsappUrl())
                                <a href="{{ $ajuste->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-success w-100">
                                    <i class="bi bi-whatsapp"></i> Escribirnos por WhatsApp
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
