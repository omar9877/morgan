@extends('layouts.web')

@section('content')
@php
    $qrUrl = $carritos->isNotEmpty() ? $ajuste->qrUrl() : null;
    $fmt = fn ($n) => \App\Support\Dinero::formato($n);
    $cuponActivo = $calculo['cupon'];
@endphp
      <!-- Page Title -->
    <div class="page-title light-background">
      <div class="container d-lg-flex justify-content-between align-items-center">
        <h1 class="mb-2 mb-lg-0">Carrito de compras</h1>
      </div>
    </div><!-- End Page Title -->

    <!-- Cart Section -->
    <section id="cart" class="cart section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row">
          <div class="col-lg-8" data-aos="fade-up" data-aos-delay="200">
            @auth
              @push('estilos')<link href="{{ asset('/assets/css/cliente.css') }}" rel="stylesheet">@endpush
              @include('web._buscador_rapido')
            @endauth
            <div class="cart-items">
              <div class="cart-header d-none d-lg-block">
                <div class="row align-items-center">
                  <div class="col-lg-6">
                    <h5>Productos</h5>
                  </div>
                  <div class="col-lg-2 text-center">
                    <h5>Precios</h5>
                  </div>
                  <div class="col-lg-2 text-center">
                    <h5>Cantidad</h5>
                  </div>
                  <div class="col-lg-2 text-center">
                    <h5>Sub total</h5>
                  </div>
                </div>
              </div>
            

            @foreach ($carritos as $carrito)
               <!-- Cart Item 1 -->
              <div class="cart-item">
                <div class="row align-items-center">
                  <div class="col-lg-6 col-12 mt-3 mt-lg-0 mb-lg-0 mb-3">
                    <div class="product-info d-flex align-items-center">
                      <div class="product-image">
                            @php
                                $imagen_producto = $carrito->producto->imagenes->first();
                                $imagen = $imagen_producto->imagen ?? '';
                            @endphp
                            <img src="{{ asset('storage/'.$imagen) }}" alt="Product"
                                class="img-fluid" loading="lazy">
                        </div>
                      <div class="product-details">
                        <h6 class="product-title">{{ $carrito->producto->nombre }}</h6>
                        @php $linea = $lineas[$carrito->id] ?? null; @endphp
                        {{-- Disponibilidad: verde = disponible, amarillo = pocas unidades --}}
                        <span class="disp {{ $carrito->producto->stock <= 5 ? 'disp-poco' : 'disp-ok' }}">{{ $carrito->producto->stock }} disponibles</span>
                        @if ($linea && $linea['promocion'])
                            <div class="mt-1"><span class="oferta-nombre {{ $linea['promocion']->clase === 'promocion' ? 'promo' : '' }}"><i class="bi bi-tag-fill"></i> {{ \Illuminate\Support\Str::limit($linea['promocion']->nombre, 26) }}</span></div>
                        @endif
                        @if ($linea && $linea['cupon_aplicado'])
                            <div class="mt-1"><span class="oferta-nombre promo"><i class="bi bi-ticket-perforated"></i> Cupón {{ $cuponActivo->codigo }}</span></div>
                        @endif
                        <br>

                        <form action="{{ url('/carrito/' . $carrito->id) }}" method="post"
                            id="miFormulario{{ $carrito->id }}" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm" type="button"
                            onclick="preguntar{{ $carrito->id }}(event)">
                                <i class="bi bi-trash"></i> Borrar
                            </button>

                        </form>
                        <script>
                            function preguntar{{ $carrito->id }}(event) {
                                event.preventDefault();
                                Swal.fire({
                                    title: '¿Desea eliminar este registro?',
                                    text: '',
                                    icon: 'question',
                                    showDenyButton: true,
                                    confirmButtonText: 'Eliminar',
                                    confirmButtonColor: ssColor('brand'),
                                    denyButtonColor: ssColor('dark'),
                                    denyButtonText: 'Cancelar',
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        // JavaScript puro para enviar el formulario
                                        document.getElementById('miFormulario{{ $carrito->id }}').submit();
                                    }
                                });
                            }
                        </script>

                    </div>
                    </div>
                  </div>
                  <div class="col-lg-2 col-12 mt-3 mt-lg-0 text-center">
                        <div class="price-tag">
                            @if ($linea && $linea['precio_final'] < $linea['precio_lista'])
                                <div class="precio-bloque justify-content-center">
                                    <span class="precio-final en-oferta" style="font-size:1.15rem">{{ $ajuste->divisa . ' ' . $fmt($linea['precio_final']) }}</span>
                                    <span class="precio-original">{{ $ajuste->divisa . ' ' . $fmt($linea['precio_lista']) }}</span>
                                </div>
                            @else
                                <span class="precio-final" style="font-size:1.15rem">{{ $ajuste->divisa . ' ' . $fmt($carrito->producto->precio_venta) }}</span>
                            @endif
                        </div>
                    </div>
                    
                  <div class="col-lg-2 col-12 mt-3 mt-lg-0 text-center">
                        <form action="{{ url('/carrito/actualizar') }}" method="post" class="d-inline">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="carrito_id" value="{{ $carrito->id }}">
                            <div class="quantity-selector">
                                <button type="submit" class="quantity-btn decrease" aria-label="Disminuir cantidad">
                                    <i class="bi bi-dash"></i>
                                </button>
                                <input type="number" aria-label="Cantidad" class="quantity-input"
                                    value="{{ $carrito->cantidad }}" min="1"
                                    max="{{ $carrito->producto->stock }}" name="cantidad">
                                <button type="submit" class="quantity-btn increase" aria-label="Aumentar cantidad">
                                    <i class="bi bi-plus"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                  <div class="col-lg-2 col-12 mt-3 mt-lg-0 text-center">
                        <div class="item-total">
                            <span>{{ $ajuste->divisa . ' ' . $fmt($linea['subtotal'] ?? ($carrito->producto->precio_venta * $carrito->cantidad)) }}</span>
                        </div>
                    </div>

                </div>
              </div><!-- End Cart Item -->

            @endforeach

             
              

              <div class="cart-actions">
                <div class="row">
                  <div class="col-lg-6 mb-3 mb-lg-0">
                  </div>

                  <div class="col-lg-6 text-md-end">
                    <form action="{{ url('/carrito/limpiar') }}" method="POST"
                        onsubmit="return confirm('¿Seguro que quieres vaciar el carrito?')">
                        @csrf
                        <button type="submit" class="btn btn-outline-remove">
                            <i class="bi bi-trash"></i> Limpiar carrito
                        </button>
                    </form>
                </div>

                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-4 mt-4 mt-lg-0" data-aos="fade-up" data-aos-delay="300">
            <div class="cart-summary">
              <h4 class="summary-title">Resumen del pedido</h4>

              {{-- Código de descuento --}}
              @if ($cuponActivo)
                <div class="cupon-aplicado mb-3">
                  <span><i class="bi bi-ticket-perforated"></i> {{ $cuponActivo->codigo }} · {{ $cuponActivo->etiqueta($ajuste->divisa) }}</span>
                  <form action="{{ route('web.carrito.cupon.quitar') }}" method="POST" class="m-0">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Quitar cupón"><i class="bi bi-x-lg"></i></button>
                  </form>
                </div>
              @else
                <form action="{{ route('web.carrito.cupon') }}" method="POST" class="cupon-caja mb-3" autocomplete="off">
                  @csrf
                  <label for="codigo_cupon" class="summary-label mb-1"><i class="bi bi-ticket-perforated"></i> ¿Tienes un código de descuento?</label>
                  <div class="input-group">
                    <input type="text" id="codigo_cupon" name="codigo" class="form-control text-uppercase" maxlength="40" placeholder="Ej: VERANO10" value="{{ old('codigo') }}" required>
                    <button class="btn btn-primary" type="submit">Aplicar</button>
                  </div>
                </form>
              @endif

              <form action="{{ route('web.paypal.pago') }}" method="POST" data-validar>
              @csrf

              <div class="mb-3">
                  <label for="ubicacion_envio" class="summary-label">Destino del envío</label>
                  @include('partials.ubicacion_select', ['name' => 'ubicacion_envio', 'id' => 'ubicacion_envio', 'valor' => $ubicacionEnvio, 'requerido' => true, 'vacio' => 'Elige el departamento o país de destino'])
                  <div class="campo-ayuda">Lo usamos para calcular el medio de envío y saber a dónde llegan los pedidos.</div>
              </div>

              <div class="mb-3">
                  <label for="direccion_envio" class="summary-label">Datos del envío de la orden</label>
                  <input type="text" id="direccion_envio" class="form-control" name="direccion_envio"
                      placeholder="Teléfono, calle y número" value="{{ old('direccion_envio', Auth::user()->direccionEnvio()) }}" required>
              </div>

              <div class="mb-2">
                  @if ($calculo['descuento_promos'] > 0 || $calculo['descuento_cupon'] > 0)
                    <div class="resumen-linea"><span>Subtotal</span><span>{{ $ajuste->divisa . ' ' . $fmt($calculo['subtotal_lista']) }}</span></div>
                    @if ($calculo['descuento_promos'] > 0)
                      <div class="resumen-linea descuento"><span><i class="bi bi-tag-fill"></i> Descuentos y promociones</span><span>- {{ $ajuste->divisa . ' ' . $fmt($calculo['descuento_promos']) }}</span></div>
                    @endif
                    @if ($calculo['descuento_cupon'] > 0)
                      <div class="resumen-linea descuento"><span><i class="bi bi-ticket-perforated"></i> Cupón {{ $cuponActivo->codigo }}</span><span>- {{ $ajuste->divisa . ' ' . $fmt($calculo['descuento_cupon']) }}</span></div>
                    @endif
                  @endif
              </div>

              <div class="summary-total">
                    <span class="summary-label">Total</span>
                    <span class="summary-value">{{ $ajuste->divisa . ' ' . $fmt($total) }}</span>
              </div>
              @if ($ajuste->tieneTipoCambio())
              <div class="small text-muted mb-3">
                  Con PayPal o tarjeta se cobra en dólares: <strong>USD {{ number_format($ajuste->aUsd($total), 2) }}</strong>
                  (tipo de cambio {{ rtrim(rtrim(number_format($ajuste->tipo_cambio, 4, '.', ''), '0'), '.') }}).
              </div>
              @endif

              <div class="checkout-button">
                <div class="checkout-button">
                  
                      <button type="submit" name="metodo" value="paypal" class="btn btn-primary w-100">
                          <i class="bi bi-paypal"></i> Pagar con PayPal
                      </button>

                      <button type="submit" name="metodo" value="tarjeta" class="btn btn-dark w-100 mt-2">
                          <i class="bi bi-credit-card"></i> Pagar con tarjeta
                      </button>
                      <div class="small text-muted mt-1 text-center">
                          Tarjeta de crédito o débito. No necesitas cuenta de PayPal y tus datos los procesa PayPal de forma segura.
                      </div>

                  @if ($qrUrl)
                  <button type="button" class="btn btn-outline-dark w-100 mt-2"
                      data-bs-toggle="modal" data-bs-target="#qrModal">
                      <i class="bi bi-qr-code"></i> Pagar con QR
                  </button>
                  @endif
              </div>
              </form>


              <div class="continue-shopping">
                <a href="{{ url('/' ) }}" class="btn btn-link w-100">
                    <i class="bi bi-arrow-left"></i> Continuar comprando
                </a>
            </div>

              <div class="payment-methods">
                <p class="payment-title">Aceptamos</p>
                <div class="payment-icons">
                  <i class="bi bi-credit-card"></i>
                  <i class="bi bi-paypal"></i>
                  <i class="bi bi-wallet2"></i>
                  <i class="bi bi-bank"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>

    </section><!-- /Cart Section -->
    <!-- Modal QR -->
    @if ($qrUrl)
    <div class="modal fade" id="qrModal" tabindex="-1" aria-labelledby="qrModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('web.qr.pago') }}" method="POST" enctype="multipart/form-data" data-validar
                    onsubmit="this.querySelector('[type=submit]').disabled = true">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="qrModalLabel">Pagar con QR</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body text-center">
                        <img src="{{ $qrUrl }}" alt="Código QR de pago"
                            class="img-fluid" style="max-width: 300px;">
                        <p class="mt-3 mb-1">Total a pagar:</p>
                        <h4 class="mb-1">{{ $ajuste->divisa . ' ' . number_format($total, 2, '.', '') }}</h4>
                        @if ($calculo['descuento_total'] > 0)<p class="small text-success mb-2">Incluye un ahorro de {{ $ajuste->divisa . ' ' . $fmt($calculo['descuento_total']) }}</p>@endif

                        <ol class="text-start small mb-3">
                            <li>Escanea el código desde la app de tu banco.</li>
                            <li>Paga exactamente el total indicado.</li>
                            <li>Escribe aquí el número de comprobante y pulsa "Ya pagué".</li>
                        </ol>

                        <div class="mb-3 text-start">
                            <label for="qr_ubicacion_envio" class="form-label">Destino del envío</label>
                            @include('partials.ubicacion_select', ['name' => 'ubicacion_envio', 'id' => 'qr_ubicacion_envio', 'valor' => $ubicacionEnvio, 'requerido' => true, 'vacio' => 'Elige el departamento o país de destino'])
                        </div>

                        <div class="mb-3 text-start">
                            <label for="qr_direccion_envio" class="form-label">Datos del envío</label>
                            <input type="text" class="form-control" id="qr_direccion_envio" name="direccion_envio"
                                maxlength="255" placeholder="Departamento, Telefono, calle y número"
                                value="{{ old('direccion_envio', Auth::user()->direccionEnvio()) }}" required>
                        </div>

                        <div class="text-start">
                            <label for="qr_referencia" class="form-label">Número de comprobante o referencia del pago</label>
                            <input type="text" class="form-control" id="qr_referencia" name="referencia"
                                maxlength="100" value="{{ old('referencia') }}" required>
                        </div>

                        <div class="text-start mt-3">
                            <label for="qr_monto" class="form-label">Monto que pagaste ({{ $ajuste->divisa }})</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" id="qr_monto" name="monto_pagado"
                                value="{{ old('monto_pagado', number_format($total, 2, '.', '')) }}" required>
                            <small class="text-muted">Debe ser igual al total de la compra.</small>
                        </div>

                        <div class="text-start mt-3">
                            <label for="qr_comprobante" class="form-label">Foto del comprobante</label>
                            <input type="file" class="form-control" id="qr_comprobante" name="comprobante"
                                accept="image/*" data-max-lado="1600">
                            <small class="text-muted">Súbela o pégala con <kbd>Ctrl</kbd>+<kbd>V</kbd> (captura copiada). Se guarda en tu pedido y ayuda a verificar tu pago más rápido.</small>
                            <div id="qr_comprobante_vista" class="mt-2" style="display:none">
                                <img alt="Vista previa del comprobante" style="max-height:140px;max-width:100%;border-radius:6px;border:1px solid var(--ss-border)">
                                <button type="button" class="btn btn-sm btn-outline-danger ms-2" id="qr_comprobante_quitar">Quitar</button>
                            </div>
                        </div>
                        <script>
                            (function () {
                                var entrada = document.getElementById('qr_comprobante');
                                var caja = document.getElementById('qr_comprobante_vista');
                                var img = caja.querySelector('img');
                                var modal = document.getElementById('qrModal');
                                function mostrar() {
                                    var f = entrada.files && entrada.files[0];
                                    if (!f) { caja.style.display = 'none'; return; }
                                    img.src = URL.createObjectURL(f);
                                    caja.style.display = 'block';
                                }
                                entrada.addEventListener('change', mostrar);
                                document.getElementById('qr_comprobante_quitar').addEventListener('click', function () {
                                    entrada.value = ''; mostrar();
                                });
                                // Pegar una captura desde el portapapeles mientras el modal está abierto
                                modal.addEventListener('paste', function (e) {
                                    var archivos = Array.from((e.clipboardData && e.clipboardData.files) || [])
                                        .filter(function (a) { return /^image\//.test(a.type); });
                                    if (!archivos.length) { return; }
                                    e.preventDefault();
                                    var ext = archivos[0].type.split('/')[1].replace('jpeg', 'jpg').replace(/[^a-z0-9].*$/, '');
                                    var original = new File([archivos[0]], 'comprobante-' + Date.now() + '.' + ext, {type: archivos[0].type});
                                    var ajustar = window.AutoImagen ? AutoImagen.procesar([original], {maxLado: 1600}) : Promise.resolve([original]);
                                    ajustar.then(function (listo) {
                                        var dt = new DataTransfer();
                                        dt.items.add(listo[0]);
                                        entrada.files = dt.files;
                                        mostrar();
                                    });
                                });
                            })();
                        </script>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Ya pagué
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modal = document.getElementById('qrModal');
            if (!modal) { return; }
            // Al abrir el modal, copia los datos de envío que ya escribió en el resumen
            modal.addEventListener('show.bs.modal', function () {
                var origen = document.getElementById('direccion_envio');
                var destino = document.getElementById('qr_direccion_envio');
                if (origen && destino && origen.value && !destino.value) {
                    destino.value = origen.value;
                }
                // El destino elegido en el resumen se copia al formulario del QR
                var ubiOrigen = document.getElementById('ubicacion_envio');
                var ubiDestino = document.getElementById('qr_ubicacion_envio');
                if (ubiOrigen && ubiDestino && ubiOrigen.value) {
                    ubiDestino.value = ubiOrigen.value;
                }
            });
        });
    </script>
    @endif

@endsection