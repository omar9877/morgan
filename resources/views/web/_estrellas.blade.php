{{-- Popularidad real según las ventas de los últimos 90 días (sin estrellas = producto nuevo / sin historial suficiente) --}}
@if ($producto->estrellas)
    <div class="stars" title="Popularidad según ventas reales: {{ $producto->estrellas }} de 5">
        @for ($i = 1; $i <= 5; $i++)
            <i class="bi {{ $i <= $producto->estrellas ? 'bi-star-fill' : 'bi-star' }}"></i>
        @endfor
    </div>
    <span class="rating-count">({{ $producto->vendidas_90d }} vendidos)</span><br>
@else
    <span class="badge badge-nuevo">Nuevo</span><br>
@endif
