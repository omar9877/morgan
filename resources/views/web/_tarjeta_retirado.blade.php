{{-- Tarjeta de un producto agotado o retirado (sin botón de compra). Requiere: $producto y $ajuste --}}
@php
    $imagen = $producto->imagenes->first()->imagen ?? '';
    $retirado = $producto->trashed();
@endphp
<div class="col-6 col-md-4 col-lg-3">
    <div class="product-item">
        <div class="product-image position-relative">
            <img src="{{ asset('storage/' . $imagen) }}" alt="{{ $producto->nombre }}" class="img-fluid" loading="lazy" style="filter: grayscale(.85); opacity:.8">
            <span class="badge {{ $retirado ? 'bg-dark' : 'bg-secondary' }} position-absolute top-0 start-0 m-2">
                {{ $retirado ? 'Retirado' : 'Agotado' }}
            </span>
        </div>
        <button class="cart-btn" type="button" disabled>{{ $retirado ? 'Ya no disponible' : 'Agotado por ahora' }}</button>
        <div class="product-info">
            <div class="product-category">{{ $producto->nombre }}</div>
            <h4 class="product-name">
                <a href="{{ url('/producto/' . $producto->id) }}">{{ $producto->descripcion_corta }}</a>
            </h4>
            <div class="product-price">
                <span class="current-price text-muted">{{ $ajuste->divisa . ' ' . \App\Support\Dinero::formato($producto->precio_venta) }}</span>
            </div>
        </div>
    </div>
</div>
