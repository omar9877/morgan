{{-- Sello de oferta sobre la foto (lado izquierdo). Requiere: $promocion, $info, $ajuste.
     El diseño cambia según el NOMBRE del descuento/promoción (lista en App\Support\TemaOcasion).
     Si el nombre no coincide con ninguna ocasión, usa el sello estándar. --}}
@php
    $nombreSello = trim($promocion->nombre);
    [$variante, $icono] = \App\Support\TemaOcasion::para($nombreSello);
    $valorSello = $promocion->tipo === 'porcentaje' ? '-' . $info['porcentaje'] . '%' : $promocion->etiqueta($ajuste->divisa);
    $etiquetaSello = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::limit($nombreSello, 22, '…'));
    $largo = mb_strlen($etiquetaSello) > 13;
@endphp
<span class="sello sello--{{ $variante }} {{ $largo ? 'sello--largo' : '' }}" title="{{ $nombreSello }}">
    <span class="sello__nombre"><i class="bi {{ $icono }}" aria-hidden="true"></i> {{ $etiquetaSello }}</span>
    <span class="sello__valor">{{ $valorSello }}</span>
</span>
