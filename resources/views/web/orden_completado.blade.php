@extends('layouts.web')

@section('content')
    <!-- Page Title -->
    <div class="page-title light-background">
      <div class="container d-lg-flex justify-content-between align-items-center">
        <h1 class="mb-2 mb-lg-0">Orden completada</h1>
      </div>
    </div><!-- End Page Title -->

    <section class="section">
      <div class="container text-center py-5" data-aos="fade-up" data-aos-delay="100">
        <i class="bi bi-check-circle text-success" style="font-size: 5rem;"></i>
        <h2 class="mt-3">¡Gracias por tu compra!</h2>
        <p class="text-muted">Tu pago fue procesado correctamente y tu pedido está en proceso.</p>

        <a href="{{ url('/') }}" class="btn btn-primary mt-3">
            <i class="bi bi-arrow-left"></i> Seguir comprando
        </a>
      </div>
    </section>
@endsection