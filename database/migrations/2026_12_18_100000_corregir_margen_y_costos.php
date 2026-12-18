<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Convierte los porcentajes de ganancia de "sobre el costo" a "sobre el precio de venta" (F9: PV = CU / (1 - m)),
 * para que los precios actuales se queden iguales.
 *
 *   nuevo = viejo / (100 + viejo) * 100      (30 -> 23.08, 50 -> 33.33, 100 -> 50)
 *
 * Se ejecuta UNA sola vez con php artisan migrate. Despues corre: php artisan tienda:recalcular-costos
 * No borra datos. Los productos sin % propio (null) no se tocan: usan el global.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('UPDATE ajustes SET porcentaje_ganancia = ROUND(porcentaje_ganancia / (100 + porcentaje_ganancia) * 100, 2)');
        DB::statement('UPDATE productos SET porcentaje_ganancia = ROUND(porcentaje_ganancia / (100 + porcentaje_ganancia) * 100, 2) WHERE porcentaje_ganancia IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('UPDATE ajustes SET porcentaje_ganancia = ROUND(porcentaje_ganancia / (100 - porcentaje_ganancia) * 100, 2) WHERE porcentaje_ganancia < 100');
        DB::statement('UPDATE productos SET porcentaje_ganancia = ROUND(porcentaje_ganancia / (100 - porcentaje_ganancia) * 100, 2) WHERE porcentaje_ganancia IS NOT NULL AND porcentaje_ganancia < 100');
    }
};
