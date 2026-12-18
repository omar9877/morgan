@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Pedido #{{ $orden->id }}</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li><a href="{{ url('/mis-pedidos') }}">Mis pedidos</a></li>
                    <li class="current">#{{ $orden->id }}</li>
                </ol>
            </nav>
        </div>
    </div>

    <section id="account" class="account section">
        <div class="container" data-aos="fade-up">
            <div class="row g-4">
                <div class="col-lg-3">@include('web._menu_cliente', ['activo' => 'pedidos'])</div>

                <div class="col-lg-9">
                    @php [$etPago, $clPago] = $orden->estadoPagoCliente(); @endphp

                    {{-- Seguimiento --}}
                    <div class="cl-card mb-4">
                        <div class="cl-head"><h5>Seguimiento de tu pedido</h5>
                            <span><span class="badge {{ $clPago }}">Pago: {{ $etPago }}</span></span></div>
                        <div class="cl-body">
                            @include('web._seguimiento', ['orden' => $orden])
                            @if ($orden->pagoPendiente())
                                <div class="alert alert-warning mt-3 mb-0">Estamos verificando tu pago. Mientras no lo confirmemos, el pedido no avanza.</div>
                            @endif
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="cl-card">
                                <div class="cl-head"><h5>Productos</h5></div>
                                <div class="cl-body">
                                    @foreach ($orden->detalles as $detalle)
                                        @php
                                            $producto = $detalle->producto;
                                            $imagen = $producto?->imagenes->first()->imagen ?? '';
                                        @endphp
                                        <div class="d-flex align-items-center border-bottom py-3">
                                            <img src="{{ asset('storage/' . $imagen) }}" alt="" width="64" height="64" class="rounded me-3" style="object-fit:cover" loading="lazy">
                                            <div class="flex-grow-1">
                                                <div class="fw-semibold">{{ $producto->nombre ?? 'Producto eliminado' }}</div>
                                                <div class="small text-muted">{{ $detalle->cantidad }} × {{ $ajuste->divisa }} {{ number_format($detalle->precio, 2, '.', '') }}</div>
                                            </div>
                                            <div class="fw-semibold">{{ $ajuste->divisa }} {{ number_format($detalle->precio * $detalle->cantidad, 2, '.', '') }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Comprobante de pago (solo mientras el pago no está confirmado) --}}
                            @if ($orden->pagoPendiente())
                                <div class="cl-card mt-4">
                                    <div class="cl-head"><h5>Comprobante de pago</h5></div>
                                    <div class="cl-body">
                                        <div class="alert alert-info small">
                                            Subir tu comprobante <strong>no confirma el pago</strong>: nuestro equipo lo revisa y lo aprueba o lo rechaza.
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                @if ($orden->comprobante)
                                                    <p class="small text-muted mb-1">Comprobante actual @if ($orden->comprobante_subido_at)({{ $orden->comprobante_subido_at->format('d/m/Y H:i') }})@endif</p>
                                                    <a href="{{ asset('storage/' . $orden->comprobante) }}" target="_blank" rel="noopener"><img src="{{ asset('storage/' . $orden->comprobante) }}" class="cl-preview img-fluid" alt="Comprobante"></a>
                                                    <p class="small mt-2 mb-0">Importe declarado: <strong>{{ $orden->divisa }} {{ number_format((float) $orden->monto_pagado, 2, '.', '') }}</strong>
                                                        @if ($orden->fecha_pago)<br>Fecha del pago: <strong>{{ $orden->fecha_pago->format('d/m/Y') }}</strong>@endif
                                                        <br>Referencia: <strong>{{ $orden->transaccion_id }}</strong></p>
                                                @else
                                                    <p class="text-muted small">Todavía no adjuntaste ninguna imagen.</p>
                                                @endif
                                            </div>
                                            <div class="col-md-7">
                                                <form method="POST" action="{{ route('web.pedidos.comprobante', $orden->id) }}" enctype="multipart/form-data" id="formComprobante">
                                                    @csrf
                                                    <div class="mb-2">
                                                        <label class="form-label small" for="comprobante">{{ $orden->comprobante ? 'Reemplazar imagen' : 'Imagen del comprobante' }}</label>
                                                        <input type="file" name="comprobante" id="comprobante" accept="image/*" data-max-lado="1600" class="form-control @error('comprobante') is-invalid @enderror" required>
                                                        @error('comprobante')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                        <img id="vistaPrevia" class="cl-preview img-fluid mt-2 d-none" alt="Vista previa">
                                                    </div>
                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <label class="form-label small" for="fecha_pago">Fecha del pago</label>
                                                            <input type="date" name="fecha_pago" id="fecha_pago" max="{{ now()->toDateString() }}" min="{{ now()->subDays(30)->toDateString() }}" value="{{ old('fecha_pago', optional($orden->fecha_pago)->toDateString() ?? now()->toDateString()) }}" class="form-control @error('fecha_pago') is-invalid @enderror" required>
                                                            @error('fecha_pago')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small" for="monto_pagado">Importe pagado ({{ $orden->divisa }})</label>
                                                            <input type="number" step="0.01" min="0.01" name="monto_pagado" id="monto_pagado" value="{{ old('monto_pagado', $orden->monto_pagado ?? $orden->total) }}" class="form-control @error('monto_pagado') is-invalid @enderror" required>
                                                            @error('monto_pagado')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                        </div>
                                                    </div>
                                                    <button class="btn btn-dark mt-3"><i class="bi bi-upload"></i> Enviar comprobante</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="col-lg-4">
                            <div class="cl-card">
                                <div class="cl-head"><h5>Resumen</h5></div>
                                <div class="cl-body small">
                                    <p class="mb-1">Fecha: {{ $orden->created_at->format('d/m/Y H:i') }}</p>
                                    <p class="mb-1">Método de pago: {{ $orden->metodo_pago }}</p>
                                    <p class="mb-1">Referencia: {{ $orden->transaccion_id }}</p>
                                    <p class="mb-3">Envío: {{ $orden->direccion_envio }}</p>
                                    <h5 class="mb-0">Total: {{ $orden->divisa }} {{ number_format($orden->total, 2, '.', '') }}</h5>

                                    @if ($orden->nota_admin && ! $orden->vencido())
                                        <div class="alert alert-secondary mt-3 mb-0"><strong>Nota de la tienda:</strong> {{ $orden->nota_admin }}</div>
                                    @endif
                                    @if ($orden->vencido())
                                        <div class="alert alert-secondary mt-3 mb-0">El pedido expiró porque no pudimos verificar el pago a tiempo.</div>
                                    @endif
                                </div>
                            </div>

                            @if ($orden->recibo)
                                <div class="cl-card mt-3">
                                    <div class="cl-head"><h5>Recibo</h5></div>
                                    <div class="cl-body">
                                        <p class="small mb-2">N.º <strong>{{ $orden->recibo->numero }}</strong></p>
                                        <div class="d-grid gap-2">
                                            <a href="{{ route('web.recibos.show', $orden->recibo->id) }}" target="_blank" class="btn btn-dark btn-sm"><i class="bi bi-eye"></i> Ver recibo</a>
                                            <a href="{{ route('web.recibos.pdf', $orden->recibo->id) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-file-earmark-pdf"></i> Descargar PDF</a>
                                            <a href="{{ route('web.recibos.imprimir', $orden->recibo->id) }}" target="_blank" class="btn btn-outline-dark btn-sm"><i class="bi bi-printer"></i> Imprimir</a>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <a href="{{ url('/mis-pedidos') }}" class="btn btn-outline-dark w-100 mt-3"><i class="bi bi-arrow-left"></i> Volver a mis pedidos</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        // Vista previa del comprobante antes de enviarlo
        const entrada = document.getElementById('comprobante');
        if (entrada) {
            entrada.addEventListener('change', () => {
                const vista = document.getElementById('vistaPrevia');
                const archivo = entrada.files[0];
                if (archivo && archivo.type.startsWith('image/')) {
                    vista.src = URL.createObjectURL(archivo);
                    vista.classList.remove('d-none');
                } else {
                    vista.classList.add('d-none');
                }
            });
        }
    </script>
@endpush
