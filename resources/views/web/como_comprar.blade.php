@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Cómo comprar</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Cómo comprar</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section">
        <div class="container" data-aos="fade-up">
            <div class="row g-4 mb-5">
                @foreach ([
                    ['bi-person-plus', 'Crea tu cuenta', 'Regístrate o inicia sesión. La necesitas para guardar tu carrito y seguir tus pedidos.'],
                    ['bi-search', 'Elige tus productos', 'Navega por categorías o usa el buscador, y agrégalos al carrito.'],
                    ['bi-geo-alt', 'Indica tu envío', 'Escribe tu departamento, teléfono y dirección. Puedes dejarlos guardados en Configuración.'],
                    ['bi-credit-card', 'Paga', 'Con PayPal (en dólares) o con QR desde tu banco.'],
                    ['bi-patch-check', 'Confirmamos tu pago', 'Con QR verificamos tu comprobante; con PayPal es automático.'],
                    ['bi-truck', 'Recibe tu pedido', 'Te lo enviamos por encomienda. Mira los destinos en "Lugares de envío".'],
                ] as $i => [$icono, $titulo, $texto])
                    <div class="col-lg-4 col-md-6">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge bg-dark rounded-circle me-2">{{ $i + 1 }}</span>
                                    <i class="bi {{ $icono }} fs-4 me-2"></i>
                                    <h5 class="mb-0">{{ $titulo }}</h5>
                                </div>
                                <p class="text-muted mb-0">{{ $texto }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <h4><i class="bi bi-paypal"></i> Pago con PayPal</h4>
                            <p class="text-muted mb-0">
                                Se cobra en dólares (USD).
                                @if ($ajuste && $ajuste->tieneTipoCambio())
                                    Usamos el tipo de cambio de la tienda: {{ rtrim(rtrim(number_format($ajuste->tipo_cambio, 4, '.', ''), '0'), '.') }}
                                    {{ $ajuste->divisa }} por 1 USD.
                                @endif
                                Al terminar, tu pedido queda registrado automáticamente.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <h4><i class="bi bi-qr-code"></i> Pago con QR</h4>
                            <p class="text-muted mb-0">
                                Paga desde la app de tu banco escaneando el QR del carrito, escribe el número de tu comprobante y
                                presiona "Ya pagué". Tu pedido queda <strong>pendiente de verificación</strong> hasta que confirmemos el pago.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-5">
                <a href="{{ route('web.productos') }}" class="btn btn-dark me-2">Ver productos</a>
                <a href="{{ route('web.rastrear') }}" class="btn btn-outline-dark">Rastrear un pedido</a>
            </div>
        </div>
    </section>
@endsection
