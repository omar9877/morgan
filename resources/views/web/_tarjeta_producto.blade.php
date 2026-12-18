{{-- Tarjeta de producto reutilizable. Requiere: $producto y $ajuste. Opcional: $masVendido (true) para la etiqueta "Más vendido" --}}
@php
    $agotado = $producto->stock <= 0;
    $info = $producto->precioInfo();
    $promocion = $info['promocion'];
    $esPromo = $promocion && $promocion->clase === 'promocion';
@endphp
<div class="col-6 col-md-4 col-lg-3">
    <div class="product-item {{ $promocion ? 'en-oferta' : '' }} {{ $esPromo ? 'promo' : '' }}">
        <div class="product-image">
            @if ($promocion)
                @include('web._sello_oferta')
            @endif
            @if (($masVendido ?? false) && $producto->vendidas_90d > 0)
                <span class="tag-producto tag-vendido">Más vendido</span>
            @elseif ($producto->esNuevo())
                <span class="tag-producto tag-nuevo">Nuevo</span>
            @endif
            <img src="{{ $producto->urlImagen() }}" alt="{{ $producto->nombre }}" class="img-fluid img-principal" loading="lazy">
            @if ($producto->tieneSegundaImagen())
                <img src="{{ $producto->urlImagen(1) }}" alt="" aria-hidden="true" class="img-fluid img-segunda" loading="lazy">
            @endif
            <div class="product-actions">
                <form action="{{ url('/favoritos') }}" method="POST">
                    @csrf
                    <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                    <button type="submit" class="action-btn wishlist-btn" aria-label="Agregar a favoritos">
                        <i class="bi bi-heart"></i>
                    </button>
                </form>
                <a href="{{ url('/producto/' . $producto->id) }}" class="action-btn quickview-btn" aria-label="Ver detalle">
                    <i class="bi bi-zoom-in"></i>
                </a>
            </div>
        </div>
        @if ($agotado)
            <button class="cart-btn" type="button" disabled>Agotado</button>
        @else
            <form action="{{ url('/carrito/agregar') }}" method="post">
                @csrf
                <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                <input type="hidden" name="cantidad" value="1">
                <button class="cart-btn">Agregar al carrito</button>
            </form>
        @endif
        <div class="product-info">
            <div class="product-category">{{ $producto->nombre }}</div>
            <h4 class="product-name">
                <a href="{{ url('/producto/' . $producto->id) }}">{{ $producto->descripcion_corta }}</a>
            </h4>
            <div class="product-rating mb-1">
                @include('web._estrellas')
                {{-- Disponibilidad: rojo = agotado, amarillo = pocas unidades, verde = disponible --}}
                @if ($agotado)
                    <span class="disp disp-agotado">Agotado</span>
                @elseif ($producto->stock <= 5)
                    <span class="disp disp-poco">Últimas {{ $producto->stock }} unidades</span>
                @else
                    <span class="disp disp-ok">Disponible</span>
                @endif
            </div>
            @if ($promocion && mb_strlen($promocion->nombre) > 22)
                <div class="mb-1"><span class="oferta-nombre {{ $esPromo ? 'promo' : '' }}"><i class="bi {{ $esPromo ? 'bi-stars' : 'bi-tag' }}"></i> {{ \Illuminate\Support\Str::limit($promocion->nombre, 28) }}</span></div>
            @endif
            <div class="product-price">
                @include('web._precio')
            </div>
        </div>
    </div>
</div>
