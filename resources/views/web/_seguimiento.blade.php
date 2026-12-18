{{-- Barra de progreso del pedido. Requiere $orden. Opcional: $compacto --}}
@php $seg = $orden->seguimiento(); @endphp
<ol class="cl-steps {{ $seg['cancelado'] ? 'cancelado' : '' }} {{ ($compacto ?? false) ? 'compacto' : '' }}">
    @foreach ($seg['pasos'] as $i => $paso)
        <li class="{{ $paso['estado'] }}">
            <span class="punto">@if ($paso['estado'] === 'hecho')<i class="bi bi-check-lg"></i>@else{{ $i + 1 }}@endif</span>
            <span class="txt">{{ $paso['etiqueta'] }}
                @if ($paso['fecha'] && $paso['estado'] !== 'pendiente')<small>{{ $paso['fecha']->format('d/m H:i') }}</small>@endif
            </span>
        </li>
    @endforeach
</ol>
@if ($seg['cancelado'])
    <p class="text-danger small mt-3 mb-0"><i class="bi bi-x-circle"></i> Este pedido fue cancelado.</p>
@endif
