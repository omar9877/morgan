<?php

return [

    // Horas que se reserva el stock de un pedido pagado con QR antes de cancelarlo si no se verifica el pago
    'horas_vencimiento_qr' => (int) env('TIENDA_VENCIMIENTO_QR_HORAS', 24),

    // Días de validez del enlace seguro que se envía junto al recibo
    'dias_enlace_recibo' => (int) env('TIENDA_DIAS_ENLACE_RECIBO', 30),

    // WhatsApp Business Cloud API (Meta). Sin estas credenciales NO se envía nada: el envío queda como "sin configurar".
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_id' => env('WHATSAPP_PHONE_ID'),
        'version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        // Plantilla aprobada por Meta (recomendada: permite escribir al cliente aunque no te haya escrito en 24 h).
        // Debe tener 4 variables en el cuerpo: {{1}} nombre, {{2}} n.º de recibo, {{3}} total, {{4}} enlace.
        'plantilla' => env('WHATSAPP_PLANTILLA'),
        'idioma' => env('WHATSAPP_PLANTILLA_IDIOMA', 'es'),
    ],

    // Respaldos de la base de datos
    // Número de WhatsApp de la tienda (con código de país, ej. 59162275833). Activa el botón de chat
    // y el pedido de recibos / coordinación de entrega por WhatsApp. No requiere cuenta de Meta.
    'whatsapp_numero' => env('TIENDA_WHATSAPP'),

    // Cuenta inicial del sistema (solo la usa el seeder al instalar). Cambia la clave al ingresar.
    'admin' => [
        'nombre' => env('ADMIN_NOMBRE', 'Super Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Versión beta: si tiene valor, quien entre al sitio debe escribir este código de acceso (una vez por navegador).
    'beta_clave' => env('BETA_CLAVE'),

    'respaldos' => [
        'dias_conservar' => (int) env('TIENDA_RESPALDOS_DIAS', 14),
    ],

];
