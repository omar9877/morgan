@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Rastrear pedido</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Rastrear pedido</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section">
        <div class="container" data-aos="fade-up">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-body">
                            <p class="text-muted">
                                Escribe el número de tu pedido y la referencia de tu pago (el número de comprobante del QR
                                o el código de transacción de PayPal).
                            </p>

                            <form method="POST" action="{{ route('web.rastrear.buscar') }}">
                                @csrf
                                <div class="mb-3">
                                    <label for="pedido" class="form-label">Número de pedido</label>
                                    <input type="number" min="1" name="pedido" id="pedido"
                                        class="form-control @error('pedido') is-invalid @enderror"
                                        value="{{ old('pedido', request('pedido')) }}" required>
                                    @error('pedido')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="referencia" class="form-label">Referencia del pago</label>
                                    <input type="text" maxlength="100" name="referencia" id="referencia"
                                        class="form-control @error('referencia') is-invalid @enderror"
                                        value="{{ old('referencia', request('referencia')) }}" required>
                                    @error('referencia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <button type="submit" class="btn btn-dark w-100"><i class="bi bi-search"></i> Buscar mi pedido</button>
                            </form>

                            @auth
                                <div class="text-center mt-3 small">
                                    ¿Ya tienes cuenta? <a href="{{ route('web.pedidos.index') }}">Mira todos tus pedidos</a>
                                </div>
                            @endauth
                        </div>
                    </div>

                    @if ($buscado && ! $orden)
                        <div class="alert alert-warning mt-4">
                            No encontramos un pedido con esos datos. Revisa que el número y la referencia estén bien escritos.
                        </div>
                    @endif

                    @if ($orden)
                        <div class="card mt-4 border-success">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <strong>Pedido #{{ $orden->id }}</strong>
                                <span class="text-muted small">{{ $orden->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="card-body">
                                <p class="mb-2">
                                    <span class="badge {{ $orden->claseBadgePago() }}">{{ $orden->etiquetaPago() }}</span>
                                    <span class="badge {{ $orden->claseBadgeOrden() }}">{{ $orden->estado_orden }}</span>
                                </p>
                                <p class="mb-1">Método de pago: {{ $orden->metodo_pago }}</p>
                                @if ($orden->metodo_pago === 'QR')
                                    <p class="mb-1">Comprobante N.º {{ $orden->transaccion_id }}:
                                        @if ($orden->comprobante)
                                            <span class="badge bg-success">Imagen enviada{{ $orden->comprobante_subido_at ? ' el ' . $orden->comprobante_subido_at->format('d/m/Y H:i') : '' }}</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Imagen no enviada</span>
                                        @endif
                                    </p>
                                @endif
                                <p class="mb-0 fw-semibold">Total: {{ $orden->divisa }} {{ number_format($orden->total, 2, '.', '') }}</p>
                                @if ($orden->pagoPendiente())
                                    <div class="alert alert-warning mt-3 mb-0">
                                        Estamos verificando tu pago. Te confirmaremos en cuanto lo revisemos.
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
