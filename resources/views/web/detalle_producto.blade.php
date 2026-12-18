@extends('layouts.web')

@section('content')
   
    <!-- Page Title -->
    <div class="page-title light-background">
      <div class="container d-lg-flex justify-content-between align-items-center">
        <h1 class="mb-2 mb-lg-0">   Detalle de producto: {{ $producto->nombre }}</h1>
        
      </div>
    </div><!-- End Page Title -->

    <!-- Product Details Section -->
    <section id="product-details" class="product-details section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row g-4">
          <!-- Product Gallery -->
          <div class="col-lg-7" data-aos="zoom-in" data-aos-delay="150">
            <div class="product-gallery">
              <div class="main-showcase">
                <div class="image-zoom-container" data-lupa>

                    @php
                      $imagen_producto = $producto->imagenes->first();
                      $imagen = $imagen_producto->imagen ?? '';
                    @endphp

                  <img src="{{ asset('storage/' . $imagen) }}" alt="Product Main" 
                  class="img-fluid main-product-image drift-zoom" id="main-product-image" 
                  data-zoom="{{ asset('storage/' . $imagen) }}">

                  <div class="image-navigation">
                    <button class="nav-arrow prev-image image-nav-btn prev-image" type="button" aria-label="Imagen anterior">
                      <i class="bi bi-chevron-left"></i>
                    </button>
                    <button class="nav-arrow next-image image-nav-btn next-image" type="button" aria-label="Imagen siguiente">
                      <i class="bi bi-chevron-right"></i>
                    </button>
                  </div>
                </div>
              </div>

              <p class="lupa-ayuda"><i class="bi bi-search" aria-hidden="true"></i> Pasa el cursor sobre la foto para ver los detalles</p>

              <div class="thumbnail-grid">

                @foreach ($producto->imagenes as $item)
                    <div class="thumbnail-wrapper thumbnail-item active"
                        data-image="{{ asset('storage/'.$item->imagen) }}">
                        <img src="{{ asset('storage/'.$item->imagen) }}" alt="View {{ $loop->iteration }}" alt="Product Thumbnail"
                            class="img-fluid">
                    </div>
                @endforeach

              </div>
            </div>
          </div>

          <!-- Product Details -->
          <div class="col-lg-5" data-aos="fade-left" data-aos-delay="200">
            <div class="product-details">
              <div class="product-badge-container">
                <span class="badge-category">{{ $producto->categoria->nombre ?? 'Sin categoría' }}</span>
                <div class="rating-group">
                  @include('web._estrellas')
                </div>
              </div>

              <h2 class="product-name">{{ $producto->nombre }}</h2>

              @php $infoPrecio = $producto->precioInfo(); $promoDetalle = $infoPrecio['promocion']; @endphp
              <div class="pricing-section">
                @if ($promoDetalle)
                  <div class="mb-2">
                    <span class="oferta-nombre {{ $promoDetalle->clase === 'promocion' ? 'promo' : '' }}">
                      <i class="bi {{ $promoDetalle->clase === 'promocion' ? 'bi-stars' : 'bi-tag-fill' }}"></i>
                      {{ $promoDetalle->nombre }} · {{ $promoDetalle->tipo === 'porcentaje' ? '-' . $infoPrecio['porcentaje'] . '%' : $promoDetalle->etiqueta($ajuste->divisa) }}
                      @if ($promoDetalle->fecha_fin) · hasta el {{ $promoDetalle->fecha_fin->format('d/m/Y') }}@endif
                    </span>
                    @if ($promoDetalle->descripcion)<div class="campo-ayuda">{{ $promoDetalle->descripcion }}</div>@endif
                  </div>
                @endif
                <div class="price-display">
                  @include('web._precio', ['grande' => true])
                  @if ($ajuste->tieneTipoCambio())
                    <small class="text-muted d-block">≈ USD {{ number_format($ajuste->aUsd($infoPrecio['final']), 2) }}</small>
                  @endif
                </div>
                <div class="savings-info">
                  {{-- Disponibilidad: verde = disponible, amarillo = pocas unidades, rojo = agotado o retirado --}}
                  @if (! $disponible)
                    <span class="disp disp-agotado">{{ $retirado ? 'Producto retirado' : 'Agotado' }}</span>
                  @elseif ($producto->stock <= 5)
                    <span class="disp disp-poco">Últimas {{ $producto->stock }} unidades</span>
                  @else
                    <span class="disp disp-ok">Disponible ({{ $producto->stock }})</span>
                  @endif
                </div>
              </div>

              <div class="product-description">
                <p>{{ $producto->descripcion_corta }}</p>
              </div>

            
            @if ($disponible)
            <!-- Purchase Options -->
            <form action="{{ url('/carrito/agregar') }}" method="post">
              @csrf
              <input type="hidden" name="producto_id" value="{{ $producto->id }}">
              <div class="purchase-section">
                <div class="quantity-control">
                    <label class="control-label">Cantidad:</label>
                    <div class="quantity-input-group">
                        <div class="quantity-selector">
                            <button class="quantity-btn decrease" aria-label="Disminuir cantidad" type="button">
                                <i class="bi bi-dash"></i>
                            </button>
                            <input type="number" name="cantidad" aria-label="Cantidad" class="quantity-input" value="1" min="1"
                                max="{{ $producto->stock }}">
                            <button class="quantity-btn increase" aria-label="Aumentar cantidad" type="button">
                                <i class="bi bi-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="action-buttons">
                    <button class="btn primary-action">
                        <i class="bi bi-bag-plus"></i>
                        agregar al carrito
                    </button>
                </div>
              </div>
            </form>

            {{-- El formulario de favoritos va aparte: un formulario dentro de otro no funciona en HTML --}}
            <form action="{{ url('/favoritos') }}" method="POST" class="mt-2">
                @csrf
                <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                <button type="submit" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-heart"></i> Guardar en favoritos
                </button>
            </form>

            <ul class="detalle-ayuda">
                <li><a href="{{ url('/como-comprar') }}"><i class="bi bi-question-circle" aria-hidden="true"></i> Cómo comprar</a></li>
                <li><a href="{{ url('/lugares-de-envio') }}"><i class="bi bi-truck" aria-hidden="true"></i> Lugares de envío</a></li>
                <li><a href="{{ url('/rastrear-pedido') }}"><i class="bi bi-geo-alt" aria-hidden="true"></i> Rastrear pedido</a></li>
            </ul>
            @else
            <div class="alert alert-danger mt-3" role="alert">
                <strong>{{ $retirado ? 'Este producto fue retirado de la tienda.' : 'Este producto está agotado por ahora.' }}</strong>
                <div class="small mt-1">No se puede agregar al carrito. Mira otros productos disponibles o consúltanos si quieres que lo volvamos a traer.</div>
                <div class="mt-2 d-flex flex-wrap gap-2">
                    <a href="{{ route('web.productos') }}" class="btn btn-dark btn-sm">Ver productos disponibles</a>
                    <a href="{{ route('web.retirados') }}" class="btn btn-outline-dark btn-sm">Productos retirados y agotados</a>
                    @if ($ajuste && $ajuste->whatsappUrl())
                        <a href="{{ $ajuste->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm"><i class="bi bi-whatsapp"></i> Consultar por WhatsApp</a>
                    @endif
                </div>
            </div>
            @endif

              
            </div>
          </div>
        </div>

        <!-- Information Tabs -->
        <div class="row mt-5" data-aos="fade-up" data-aos-delay="300">
          <div class="col-12">
            <div class="info-tabs-container">
              <nav class="tabs-navigation nav">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#ecommerce-product-details-5-overview" type="button">Descripcion del producto</button>
              </nav>

              <div class="tab-content">
                <!-- Overview Tab -->
                <div class="tab-pane fade show active" id="ecommerce-product-details-5-overview">
                    <div class="overview-content">
                        <div class="row g-4">
                            <div class="col-lg-12">
                                <div class="content-section">
                                    {!! \App\Support\HtmlSeguro::limpiar($producto->descripcion_larga) !!}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Technical Details Tab -->
                <div class="tab-pane fade" id="ecommerce-product-details-5-technical">
                  <div class="technical-content">
                    <div class="row g-4">
                      <div class="col-md-6">
                        <div class="tech-group">
                          <h4>Audio Specifications</h4>
                          <div class="spec-table">
                            <div class="spec-row">
                              <span class="spec-name">Frequency Range</span>
                              <span class="spec-value">15Hz - 25kHz</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Driver Diameter</span>
                              <span class="spec-value">50mm Dynamic</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Sensitivity</span>
                              <span class="spec-value">98dB SPL</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Impedance</span>
                              <span class="spec-value">24 Ohm</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">THD</span>
                              <span class="spec-value">&lt; 0.5%</span>
                            </div>
                          </div>
                        </div>
                      </div>

                      <div class="col-md-6">
                        <div class="tech-group">
                          <h4>Connectivity &amp; Power</h4>
                          <div class="spec-table">
                            <div class="spec-row">
                              <span class="spec-name">Wireless Protocol</span>
                              <span class="spec-value">Bluetooth 5.3</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Range</span>
                              <span class="spec-value">Up to 30ft (10m)</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Battery Capacity</span>
                              <span class="spec-value">800mAh Li-ion</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Usage Time</span>
                              <span class="spec-value">35+ hours</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Charge Time</span>
                              <span class="spec-value">2.5 hours</span>
                            </div>
                          </div>
                        </div>
                      </div>

                      <div class="col-md-6">
                        <div class="tech-group">
                          <h4>Physical Dimensions</h4>
                          <div class="spec-table">
                            <div class="spec-row">
                              <span class="spec-name">Weight</span>
                              <span class="spec-value">285g</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Dimensions</span>
                              <span class="spec-value">190 x 165 x 82mm</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Ear Cup Material</span>
                              <span class="spec-value">Memory Foam</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Headband</span>
                              <span class="spec-value">Adjustable Steel</span>
                            </div>
                          </div>
                        </div>
                      </div>

                      <div class="col-md-6">
                        <div class="tech-group">
                          <h4>Advanced Features</h4>
                          <div class="spec-table">
                            <div class="spec-row">
                              <span class="spec-name">Noise Cancellation</span>
                              <span class="spec-value">Hybrid ANC</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Voice Assistant</span>
                              <span class="spec-value">Siri &amp; Google</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Microphone Type</span>
                              <span class="spec-value">Dual Array</span>
                            </div>
                            <div class="spec-row">
                              <span class="spec-name">Water Rating</span>
                              <span class="spec-value">IPX5</span>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Reviews Tab -->
                <div class="tab-pane fade" id="ecommerce-product-details-5-customer-reviews">
                  <div class="reviews-content">
                    <div class="reviews-header">
                      <div class="rating-overview">
                        <div class="average-score">
                          <div class="score-display">4.6</div>
                          <div class="score-stars">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-half"></i>
                          </div>
                          <div class="total-reviews">127 customer reviews</div>
                        </div>

                        <div class="rating-distribution">
                          <div class="rating-row">
                            <span class="stars-label">5★</span>
                            <div class="progress-container">
                              <div class="progress-fill" style="width: 68%;"></div>
                            </div>
                            <span class="count-label">86</span>
                          </div>
                          <div class="rating-row">
                            <span class="stars-label">4★</span>
                            <div class="progress-container">
                              <div class="progress-fill" style="width: 22%;"></div>
                            </div>
                            <span class="count-label">28</span>
                          </div>
                          <div class="rating-row">
                            <span class="stars-label">3★</span>
                            <div class="progress-container">
                              <div class="progress-fill" style="width: 6%;"></div>
                            </div>
                            <span class="count-label">8</span>
                          </div>
                          <div class="rating-row">
                            <span class="stars-label">2★</span>
                            <div class="progress-container">
                              <div class="progress-fill" style="width: 3%;"></div>
                            </div>
                            <span class="count-label">4</span>
                          </div>
                          <div class="rating-row">
                            <span class="stars-label">1★</span>
                            <div class="progress-container">
                              <div class="progress-fill" style="width: 1%;"></div>
                            </div>
                            <span class="count-label">1</span>
                          </div>
                        </div>
                      </div>

                      <div class="write-review-cta">
                        <h4>Share Your Experience</h4>
                        <p>Help others make informed decisions</p>
                        <button class="btn review-btn">Write Review</button>
                      </div>
                    </div>

                    <div class="customer-reviews-list">
                      <div class="review-card">
                        <div class="reviewer-profile">
                          <img src="assets/img/person/person-f-3.webp" alt="Customer" class="profile-pic">
                          <div class="profile-details">
                            <div class="customer-name">Sarah Martinez</div>
                            <div class="review-meta">
                              <div class="review-stars">
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                              </div>
                              <span class="review-date">March 28, 2024</span>
                            </div>
                          </div>
                        </div>
                        <h5 class="review-headline">Outstanding audio quality and comfort</h5>
                        <div class="review-text">
                          <p>Sed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium, totam rem aperiam. Eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae dicta sunt explicabo.</p>
                        </div>
                        <div class="review-actions">
                          <button class="action-btn"><i class="bi bi-hand-thumbs-up"></i> Helpful (12)</button>
                          <button class="action-btn"><i class="bi bi-chat-dots"></i> Reply</button>
                        </div>
                      </div>

                      <div class="review-card">
                        <div class="reviewer-profile">
                          <img src="assets/img/person/person-m-5.webp" alt="Customer" class="profile-pic">
                          <div class="profile-details">
                            <div class="customer-name">David Chen</div>
                            <div class="review-meta">
                              <div class="review-stars">
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star"></i>
                              </div>
                              <span class="review-date">March 15, 2024</span>
                            </div>
                          </div>
                        </div>
                        <h5 class="review-headline">Great value, minor connectivity issues</h5>
                        <div class="review-text">
                          <p>Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur magni dolores eos qui ratione voluptatem sequi nesciunt. Overall satisfied with the purchase.</p>
                        </div>
                        <div class="review-actions">
                          <button class="action-btn"><i class="bi bi-hand-thumbs-up"></i> Helpful (8)</button>
                          <button class="action-btn"><i class="bi bi-chat-dots"></i> Reply</button>
                        </div>
                      </div>

                      <div class="review-card">
                        <div class="reviewer-profile">
                          <img src="assets/img/person/person-f-7.webp" alt="Customer" class="profile-pic">
                          <div class="profile-details">
                            <div class="customer-name">Emily Rodriguez</div>
                            <div class="review-meta">
                              <div class="review-stars">
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                              </div>
                              <span class="review-date">February 22, 2024</span>
                            </div>
                          </div>
                        </div>
                        <h5 class="review-headline">Perfect for work-from-home setup</h5>
                        <div class="review-text">
                          <p>At vero eos et accusamus et iusto odio dignissimos ducimus qui blanditiis praesentium voluptatum deleniti atque corrupti quos dolores et quas molestias excepturi sint occaecati cupiditate non provident.</p>
                        </div>
                        <div class="review-actions">
                          <button class="action-btn"><i class="bi bi-hand-thumbs-up"></i> Helpful (15)</button>
                          <button class="action-btn"><i class="bi bi-chat-dots"></i> Reply</button>
                        </div>
                      </div>

                      <div class="load-more-section">
                        <button class="btn load-more-reviews">Show More Reviews</button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section><!-- /Product Details Section --> 

@endsection

@push('scripts')
    <script src="{{ asset('assets/js/strike-lupa.js') }}"></script>
@endpush
