@php
    /** $modo: pantalla | imprimir | pdf   ·   Plantilla tamaño carta (8,5 x 11 pulgadas) */
    $esPdf = $modo === 'pdf';

    $imagenUrl = function (?string $rel) use ($esPdf) {
        if (! $rel) {
            return null;
        }
        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        if ($esPdf) {
            // dompdf no lee WEBP: esas imágenes se omiten del PDF
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
                return null;
            }
            $ruta = \Illuminate\Support\Facades\Storage::disk('public')->path($rel);

            return is_file($ruta) ? str_replace('\\', '/', $ruta) : null;
        }

        return asset('storage/' . $rel);
    };
    $m = fn ($n) => number_format((float) $n, 2, '.', ',');
    $logo = $imagenUrl($d['negocio']['logo'] ?? null);
    $distintaDivisa = $recibo->divisa !== $d['divisa_items'];
    // Con 6 a 9 productos se compacta la tabla para que el pie no quede solo en una segunda hoja
    $compacto = count($d['items']) >= 6 && count($d['items']) <= 12;
    $sinImagenes = count($d['items']) >= 7 && count($d['items']) <= 12; // con muchas líneas las miniaturas recargan el documento
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo {{ $recibo->numero }}</title>
    <style>
        @page { size: letter portrait; margin: 12mm 15mm 17mm 15mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; font-size: 10pt; color: #252223; line-height: 1.3; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .muted { color: #6b7280; }
        .small { font-size: 8.5pt; }
        .right { text-align: right; }
        .center { text-align: center; }
        .titulo-doc { font-size: 22pt; font-weight: bold; letter-spacing: 1px; color: #111827; margin: 0; }
        .negocio { font-size: 14pt; font-weight: bold; color: #111827; }
        .linea { border: 0; border-top: 2px solid #111827; margin: 8px 0 11px; }
        .caja { border: 1px solid #d1d5db; border-radius: 4px; padding: 9px 11px; }
        .caja h4 { margin: 0 0 5px; font-size: 8.5pt; text-transform: uppercase; letter-spacing: .6px; color: #6b7280; }
        .caja p { margin: 0 0 2px; }
        .sello { display: inline-block; padding: 3px 10px; border: 1.5px solid #15803d; color: #15803d; font-weight: bold; font-size: 9pt; border-radius: 3px; text-transform: uppercase; }
        table.items { margin-top: 12px; }
        table.items thead { display: table-header-group; }
        table.items th { background: #111827; color: #fff; font-size: 8.5pt; text-transform: uppercase; letter-spacing: .4px; padding: 6px 8px; text-align: left; }
        table.items th.right { text-align: right; }
        table.items td { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; }
        table.items tr { page-break-inside: avoid; }
        table.items.compacto td { padding: 2px 8px; font-size: 9.5pt; }
        table.items.compacto img { width: 24px; height: 24px; }
        table.items img { width: 34px; height: 34px; object-fit: cover; border: 1px solid #e5e7eb; }
        table.totales { width: 55%; margin-left: 45%; margin-top: 8px; page-break-inside: avoid; }
        table.totales td { padding: 4px 8px; }
        table.totales tr.final td { border-top: 2px solid #111827; font-size: 12.5pt; font-weight: bold; color: #111827; padding-top: 7px; }
        .bloque { page-break-inside: avoid; }
        .nota { margin-top: 8px; padding: 6px 11px; background: #f9fafb; border-left: 3px solid #9ca3af; }
        .gracias { margin-top: 8px; text-align: center; font-size: 11pt; font-weight: bold; color: #111827; }
        .pie-fijo { position: fixed; left: 0; right: 0; bottom: -14mm; }
        .pie-fijo .gracias { margin-top: 0; }
        .legal { margin-top: 4px; padding-top: 4px; border-top: 1px solid #e5e7eb; text-align: center; font-size: 7.5pt; line-height: 1.25; color: #6b7280; }

        @if (! $esPdf)
        /* Vista en pantalla: hoja carta sobre fondo gris; al imprimir se quita todo lo que no es el recibo */
        body { background: #e5e7eb; }
        .barra { max-width: 8.5in; margin: 0 auto; padding: 14px 8px 0; display: flex; flex-wrap: wrap; gap: 8px; justify-content: space-between; align-items: center; font-family: Arial, sans-serif; }
        .barra a, .barra button { font: 600 14px Arial, sans-serif; padding: 9px 16px; border-radius: 6px; border: 1px solid #111827; background: #fff; color: #111827; text-decoration: none; cursor: pointer; }
        .barra .principal { background: #111827; color: #fff; }
        .aviso { max-width: 8.5in; margin: 10px auto 0; padding: 9px 14px; background: #fef3c7; border: 1px solid #fcd34d; border-radius: 6px; font: 14px Arial, sans-serif; color: #92400e; }
        @media print { .aviso { display: none !important; } }
        .hoja { width: 8.5in; max-width: 100%; margin: 12px auto 28px; background: #fff; padding: 16mm 15mm; box-shadow: 0 2px 14px rgba(0,0,0,.18); }
        @media print { body { background: #fff; } .barra { display: none !important; } .hoja { box-shadow: none; margin: 0; padding: 0; width: auto; } }
        @media (max-width: 640px) { .hoja { padding: 14px; } table.totales { width: 100%; margin-left: 0; } }
        @endif
    </style>
</head>
<body>
@if (! $esPdf)
    @include('recibos._barra')
@endif

<div class="hoja">
    {{-- Encabezado --}}
    <table>
        <tr>
            <td style="width:58%;">
                <table><tr>
                    @if ($logo)
                        <td style="width:70px;"><img src="{{ $logo }}" alt="" style="width:60px;height:60px;object-fit:contain;"></td>
                    @endif
                    <td>
                        <div class="negocio">{{ $d['negocio']['nombre'] }}</div>
                        @if ($d['negocio']['sucursal'])<div class="small muted">{{ $d['negocio']['sucursal'] }}</div>@endif
                        @if ($d['negocio']['direccion'])<div class="small">{{ $d['negocio']['direccion'] }}</div>@endif
                        <div class="small">
                            @if ($d['negocio']['telefono']) Tel. {{ $d['negocio']['telefono'] }} @endif
                            @if ($d['negocio']['email']) &middot; {{ $d['negocio']['email'] }} @endif
                        </div>
                        @if ($d['negocio']['web'])<div class="small">{{ $d['negocio']['web'] }}</div>@endif
                    </td>
                </tr></table>
            </td>
            <td class="right" style="width:42%;">
                <p class="titulo-doc">RECIBO</p>
                <div style="font-size:12pt;font-weight:bold;">N.º {{ $recibo->numero }}</div>
                <div class="small muted">Emitido el {{ $recibo->emitido_at->format('d/m/Y') }} a las {{ $recibo->emitido_at->format('H:i') }}</div>
                <div style="margin-top:6px;"><span class="sello">{{ $d['pago']['estado'] }}</span></div>
            </td>
        </tr>
    </table>
    <hr class="linea">

    {{-- Cliente y pedido --}}
    <table class="bloque">
        <tr>
            <td style="width:49%;">
                <div class="caja">
                    <h4>Cliente</h4>
                    <p><strong>{{ $d['cliente']['nombre'] }}</strong></p>
                    @if ($d['cliente']['email'])<p class="small">{{ $d['cliente']['email'] }}</p>@endif
                    @if ($d['cliente']['telefono'])<p class="small">Tel. {{ $d['cliente']['telefono'] }}</p>@endif
                    @if ($d['pedido']['envio'] && $d['pedido']['origen'] !== 'Venta en mostrador')<p class="small muted">Envío: {{ $d['pedido']['envio'] }}</p>@endif
                </div>
            </td>
            <td style="width:2%;"></td>
            <td style="width:49%;">
                <div class="caja">
                    <h4>Pedido y pago</h4>
                    <p>Pedido: <strong>#{{ $d['pedido']['id'] }}</strong> <span class="muted small">({{ $d['pedido']['origen'] }})</span></p>
                    <p class="small">Fecha del pedido: {{ $d['pedido']['fecha'] }}</p>
                    <p class="small">Método de pago: <strong>{{ $d['pago']['metodo'] }}</strong></p>
                    <p class="small">Pagado el: {{ $d['pago']['fecha'] }}</p>
                    @if ($d['pago']['transaccion'])<p class="small">Transacción: {{ $d['pago']['transaccion'] }}</p>@endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Detalle --}}
    <table class="items {{ $compacto ? 'compacto' : '' }}">
        <thead>
            <tr>
                <th style="width:8%;"></th>
                <th>Producto</th>
                <th class="right" style="width:9%;">Cant.</th>
                <th class="right" style="width:19%;">P. unitario</th>
                <th class="right" style="width:19%;">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($d['items'] as $item)
                @php $img = $sinImagenes ? null : $imagenUrl($item['imagen'] ?? null); @endphp
                <tr>
                    <td>@if ($img)<img src="{{ $img }}" alt="">@endif</td>
                    <td>
                        <strong>{{ $item['producto'] }}</strong>
                        @if ($item['codigo'] && $compacto)<span class="small muted"> · Cód. {{ $item['codigo'] }}</span>@elseif ($item['codigo'])<div class="small muted">Cód. {{ $item['codigo'] }}</div>@endif
                    </td>
                    <td class="right">{{ $item['cantidad'] }}</td>
                    <td class="right">{{ $m($item['precio']) }}</td>
                    <td class="right">{{ $m($item['subtotal']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Totales --}}
    <table class="totales">
        <tr><td class="muted">Subtotal ({{ $d['divisa_items'] }})</td><td class="right">{{ $m($d['subtotal']) }}</td></tr>
        @if ($d['descuento'] > 0)
            <tr><td class="muted">Descuentos</td><td class="right">- {{ $m($d['descuento']) }}</td></tr>
        @endif
        @if ($distintaDivisa)
            <tr><td class="muted">Total en {{ $d['divisa_items'] }}</td><td class="right">{{ $m($d['total_base']) }}</td></tr>
            @if ($d['tipo_cambio'])
                <tr><td class="muted small">Tipo de cambio</td><td class="right small">{{ rtrim(rtrim(number_format($d['tipo_cambio'], 4, '.', ''), '0'), '.') }} {{ $d['divisa_items'] }} = 1 {{ $recibo->divisa }}</td></tr>
            @endif
        @endif
        <tr class="final"><td>TOTAL PAGADO</td><td class="right">{{ $recibo->divisa }} {{ $m($recibo->total) }}</td></tr>
    </table>

    @if (filled($d['observaciones']))
        <div class="nota bloque"><strong class="small">Observaciones</strong><br>{{ $d['observaciones'] }}</div>
    @endif

    @unless ($esPdf)
        <div class="bloque">
            <div class="gracias">¡Gracias por tu compra!</div>
            <div class="legal">
                Recibo comercial emitido por {{ $d['negocio']['nombre'] }}. Es un comprobante de pago de esta compra y
                <strong>no constituye una factura fiscal</strong>. Conserva este documento como respaldo de tu compra.
            </div>
        </div>
    @endunless
</div>

@if ($esPdf)
    {{-- En el PDF el agradecimiento y el aviso legal se repiten al pie de cada hoja --}}
    <div class="pie-fijo">
        <div class="gracias">¡Gracias por tu compra!</div>
        <div class="legal">
            Recibo comercial emitido por {{ $d['negocio']['nombre'] }}. Es un comprobante de pago de esta compra y
            <strong>no constituye una factura fiscal</strong>. Conserva este documento como respaldo de tu compra.
        </div>
    </div>
@endif

@if ($modo === 'imprimir')
    <script>window.addEventListener('load', function () { window.print(); });</script>
@endif
</body>
</html>
