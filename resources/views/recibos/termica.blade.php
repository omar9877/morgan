@php
    /** $modo: pantalla | imprimir | pdf   ·   Ticket para impresora térmica: $anchoMm = 80 o 58 (ancho del rollo) */
    $esPdf = $modo === 'pdf';
    $angosto = $anchoMm <= 58;
    $m = fn ($n) => number_format((float) $n, 2, '.', ',');
    $distintaDivisa = $recibo->divisa !== $d['divisa_items'];
    $fuente = $angosto ? '7pt' : '8.5pt';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket {{ $recibo->numero }}</title>
    <style>
        @if ($esPdf)
        @page { size: {{ $anchoMm }}mm {{ $altoMm }}mm; margin: 2mm 2.5mm; }
        @else
        @page { size: {{ $anchoMm }}mm auto; margin: 0; }
        @endif
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; font-size: {{ $fuente }}; color: #000; line-height: 1.25; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 0; }
        .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
        .grande { font-size: {{ $angosto ? '10pt' : '12pt' }}; font-weight: bold; }
        .sep { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
        .chico { font-size: {{ $angosto ? '6pt' : '7pt' }}; }
        .item td { padding-top: 2px; }
        .total td { font-size: {{ $angosto ? '9pt' : '11pt' }}; font-weight: bold; padding-top: 3px; border-top: 1px solid #000; }
        @if (! $esPdf)
        body { background: #e5e7eb; }
        .ticket { width: {{ $anchoMm }}mm; max-width: 100%; margin: 14px auto 28px; background: #fff; padding: 3mm; box-shadow: 0 2px 14px rgba(0,0,0,.18); }
        @media print { body { background: #fff; } .ticket { width: {{ $anchoMm }}mm; margin: 0; box-shadow: none; } }
        @else
        .ticket { width: 100%; }
        @endif
    </style>
</head>
<body>
@if (! $esPdf)
    @include('recibos._barra')
@endif

<div class="ticket">
    <div class="c">
        <div class="grande">{{ $d['negocio']['nombre'] }}</div>
        @if ($d['negocio']['sucursal'])<div>{{ $d['negocio']['sucursal'] }}</div>@endif
        @if ($d['negocio']['direccion'])<div>{{ $d['negocio']['direccion'] }}</div>@endif
        @if ($d['negocio']['telefono'])<div>Tel. {{ $d['negocio']['telefono'] }}</div>@endif
    </div>
    <hr class="sep">

    <div class="c b">RECIBO N.º {{ $recibo->numero }}</div>
    <div class="c">{{ $recibo->emitido_at->format('d/m/Y H:i') }}</div>
    <hr class="sep">

    <div><span class="b">Cliente:</span> {{ $d['cliente']['nombre'] }}</div>
    <div><span class="b">Pedido:</span> #{{ $d['pedido']['id'] }} ({{ $d['pedido']['origen'] }})</div>
    <div><span class="b">Pago:</span> {{ $d['pago']['metodo'] }}</div>
    @if ($d['pago']['transaccion'])<div class="chico">Transacción: {{ $d['pago']['transaccion'] }}</div>@endif
    <hr class="sep">

    <table>
        @foreach ($d['items'] as $item)
            <tr class="item"><td colspan="2" class="b">{{ $item['producto'] }}</td></tr>
            <tr>
                <td>{{ $item['cantidad'] }} x {{ $m($item['precio']) }}</td>
                <td class="r">{{ $m($item['subtotal']) }}</td>
            </tr>
        @endforeach
    </table>
    <hr class="sep">

    <table>
        <tr><td>Subtotal ({{ $d['divisa_items'] }})</td><td class="r">{{ $m($d['subtotal']) }}</td></tr>
        @if ($d['descuento'] > 0)
            <tr><td>Descuentos</td><td class="r">- {{ $m($d['descuento']) }}</td></tr>
        @endif
        @if ($distintaDivisa)
            <tr><td>Total en {{ $d['divisa_items'] }}</td><td class="r">{{ $m($d['total_base']) }}</td></tr>
        @endif
        <tr class="total"><td>TOTAL {{ $recibo->divisa }}</td><td class="r">{{ $m($recibo->total) }}</td></tr>
    </table>

    @if (filled($d['observaciones']))
        <hr class="sep">
        <div class="chico"><span class="b">Obs.:</span> {{ $d['observaciones'] }}</div>
    @endif

    <hr class="sep">
    <div class="c b">¡Gracias por tu compra!</div>
    <div class="c chico">Comprobante de pago. No constituye factura fiscal.</div>
    <div class="c chico">&nbsp;</div>
</div>

@if ($modo === 'imprimir')
    <script>window.addEventListener('load', function () { window.print(); });</script>
@endif
</body>
</html>
