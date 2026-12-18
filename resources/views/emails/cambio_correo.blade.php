<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:24px;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#222;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;margin:0 auto;background:#fff;border-radius:8px;">
        <tr><td style="padding:24px;">
            <p style="margin:0 0 12px;font-size:16px;">Hola {{ $nombre }},</p>
            <p style="margin:0 0 16px;line-height:1.5;">Pediste cambiar el correo de tu cuenta en <strong>{{ $tienda }}</strong> a esta dirección. Para confirmarlo, pulsa el botón:</p>
            <p style="text-align:center;margin:20px 0;"><a href="{{ $enlace }}" style="background:#111827;color:#fff;text-decoration:none;padding:12px 22px;border-radius:6px;display:inline-block;">Confirmar mi nuevo correo</a></p>
            <p style="margin:0;font-size:12px;color:#6b7280;line-height:1.5;">El enlace vence en 60 minutos. Si no fuiste tú, ignora este mensaje: tu correo actual no cambiará.</p>
        </td></tr>
    </table>
</body>
</html>
