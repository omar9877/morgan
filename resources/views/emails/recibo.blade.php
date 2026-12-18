<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:24px;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#222;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;">
        <tr><td style="background:#111827;color:#fff;padding:20px 24px;font-size:18px;font-weight:bold;">{{ $d['negocio']['nombre'] }}</td></tr>
        <tr><td style="padding:24px;">
            <p style="margin:0 0 12px;font-size:16px;">Hola {{ $d['cliente']['nombre'] }},</p>
            <p style="margin:0 0 16px;line-height:1.5;">¡Gracias por tu compra! Confirmamos el pago de tu pedido <strong>#{{ $d['pedido']['id'] }}</strong>.</p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="6" style="background:#f9fafb;border-radius:6px;font-size:14px;">
                <tr><td>Recibo</td><td align="right"><strong>{{ $recibo->numero }}</strong></td></tr>
                <tr><td>Fecha</td><td align="right">{{ $recibo->emitido_at->format('d/m/Y H:i') }}</td></tr>
                <tr><td>Método de pago</td><td align="right">{{ $recibo->metodo_pago }}</td></tr>
                <tr><td>Importe pagado</td><td align="right"><strong>{{ $recibo->divisa }} {{ number_format((float) $recibo->total, 2, '.', '') }}</strong></td></tr>
            </table>
            <p style="margin:20px 0;text-align:center;">
                <a href="{{ $enlace }}" style="background:#111827;color:#fff;text-decoration:none;padding:12px 22px;border-radius:6px;display:inline-block;">Ver mi compra y recibo</a>
            </p>
            <p style="margin:0;font-size:12px;color:#6b7280;line-height:1.5;">El recibo viene adjunto en PDF. Es un comprobante comercial de tu compra y no reemplaza una factura fiscal.<br>El enlace es personal y vence en {{ config('tienda.dias_enlace_recibo') }} días; también puedes ver tus recibos entrando a tu cuenta.</p>
        </td></tr>
    </table>
</body>
</html>
