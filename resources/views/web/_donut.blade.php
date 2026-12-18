{{-- Indicador circular. Requiere $segmentos = [[etiqueta, valor, color], ...] y $centro (texto grande) / $centroEtiqueta --}}
@php
    $total = collect($segmentos)->sum(fn ($s) => $s[1]);
    $grados = [];
    $acumulado = 0;
    foreach ($segmentos as [$et, $valor, $color]) {
        if ($valor > 0) {
            $inicio = $acumulado / $total * 360;
            $acumulado += $valor;
            $grados[] = "{$color} {$inicio}deg " . ($acumulado / $total * 360) . 'deg';
        }
    }
    $fondo = $total > 0 ? 'conic-gradient(' . implode(', ', $grados) . ')' : 'conic-gradient(var(--ss-surface-2) 0 360deg)';
@endphp
<div class="cl-donut-wrap">
    <div class="cl-donut" style="background: {{ $fondo }}" role="img" aria-label="{{ collect($segmentos)->map(fn ($s) => $s[0] . ': ' . $s[1])->implode(', ') }}">
        <div class="centro"><strong>{{ $centro ?? $total }}</strong><span>{{ $centroEtiqueta ?? 'pedidos' }}</span></div>
    </div>
    <ul class="cl-leyenda">
        @foreach ($segmentos as [$et, $valor, $color])
            <li><span class="pt" style="background: {{ $color }}"></span>{{ $et }}<b>{{ $valor }}</b></li>
        @endforeach
    </ul>
</div>
