<?php

namespace App\Support;

/** Qué métodos de pago están realmente disponibles según la configuración (.env y Ajustes). */
class Pagos
{
    /** PayPal solo se ofrece si hay credenciales del modo activo (sandbox o live). */
    public static function paypalDisponible(): bool
    {
        $modo = config('paypal.mode') === 'live' ? 'live' : 'sandbox';

        return filled(config("paypal.{$modo}.client_id")) && filled(config("paypal.{$modo}.client_secret"));
    }
}
