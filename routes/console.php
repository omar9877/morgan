<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Vence pedidos QR sin pago, recalcula estrellas y alertas. Requiere el cron del scheduler
// (en local: php artisan schedule:work).
Illuminate\Support\Facades\Schedule::command('tienda:procesar')->hourly()->withoutOverlapping();

// Respaldo diario de la base de datos (con verificación de integridad). Guarda en storage/app/respaldos.
Illuminate\Support\Facades\Schedule::command('tienda:respaldo')->dailyAt('02:30')->withoutOverlapping();
