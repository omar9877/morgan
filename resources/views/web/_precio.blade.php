{{-- Precio de un producto: precio final y, si hay descuento o promoción vigente, el precio original tachado.
     Requiere: $producto y $ajuste. Opcional: $grande --}}
@php
    $info = $producto->precioInfo();
    $enOferta = $info['en_oferta'];
@endphp
<div class="precio-bloque {{ ($grande ?? false) ? 'precio-grande' : '' }}">
    <span class="precio-final {{ $enOferta ? 'en-oferta' : '' }}">{{ $ajuste->divisa . ' ' . \App\Support\Dinero::formato($info['final']) }}</span>
    @if ($enOferta)
        <span class="precio-original" aria-label="Precio original">{{ $ajuste->divisa . ' ' . \App\Support\Dinero::formato($info['lista']) }}</span>
        <span class="precio-ahorro">Ahorras {{ $ajuste->divisa . ' ' . \App\Support\Dinero::formato($info['ahorro']) }}</span>
    @endif
</div>
