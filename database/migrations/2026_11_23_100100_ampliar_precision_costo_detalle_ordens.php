<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El costo unitario ahora lleva gastos repartidos (4 decimales). Guardar el costo de cada venta
     * con 2 decimales haría que la ganancia histórica se desvíe por redondeo.
     */
    public function up(): void
    {
        Schema::table('detalle_ordens', function (Blueprint $table) {
            $table->decimal('costo', 12, 4)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('detalle_ordens', function (Blueprint $table) {
            $table->decimal('costo', 10, 2)->nullable()->change();
        });
    }
};
