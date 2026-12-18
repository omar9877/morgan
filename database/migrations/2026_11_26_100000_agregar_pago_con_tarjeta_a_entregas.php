<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cada punto de entrega en mano y cada tarifa a domicilio puede indicar si se acepta
 * pago con tarjeta de débito o crédito al momento de la entrega.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['puntos_entrega', 'tarifas_domicilio'] as $tabla) {
            if (Schema::hasTable($tabla) && ! Schema::hasColumn($tabla, 'acepta_tarjeta')) {
                Schema::table($tabla, function (Blueprint $table) {
                    $table->boolean('acepta_tarjeta')->default(false);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['puntos_entrega', 'tarifas_domicilio'] as $tabla) {
            if (Schema::hasTable($tabla) && Schema::hasColumn($tabla, 'acepta_tarjeta')) {
                Schema::table($tabla, function (Blueprint $table) {
                    $table->dropColumn('acepta_tarjeta');
                });
            }
        }
    }
};
