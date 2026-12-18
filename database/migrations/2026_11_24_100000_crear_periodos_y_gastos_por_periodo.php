<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reparto de gastos por período:
 *  - periodos / gastos_periodo: gastos de viaje y fijos de cada período (~30 días), con los factores guardados para auditoría
 *  - compras.periodo_id: cada compra pertenece al período que contiene su fecha
 *  - productos.factor_gastos: % de gastos que lleva el costo del producto (el del último período en que se compró)
 *
 * Es re-ejecutable: MySQL no deshace los CREATE TABLE si una migración falla a medias.
 * Las compras anteriores quedan sin período (sin gastos repartidos), así que ningún costo ni precio cambia al migrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('periodos')) {
            Schema::create('periodos', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 100);
                $table->date('fecha_inicio');
                $table->date('fecha_fin');
                $table->string('estado', 10)->default('abierto'); // abierto | cerrado
                $table->decimal('total_compra', 14, 4)->default(0);
                $table->decimal('gastos_viaje', 12, 2)->default(0);
                $table->decimal('gastos_fijos', 12, 2)->default(0);
                $table->decimal('factor_viaje', 12, 8)->default(0);
                $table->decimal('factor_fijo', 12, 8)->default(0);
                $table->timestamp('cerrado_at')->nullable();
                $table->timestamps();

                $table->index('fecha_inicio');
            });
        }

        if (! Schema::hasTable('gastos_periodo')) {
            Schema::create('gastos_periodo', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periodo_id')->constrained('periodos')->cascadeOnDelete();
                $table->string('tipo', 10);            // viaje | fijo
                $table->string('concepto', 100);
                $table->decimal('monto', 12, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('compras', 'periodo_id')) {
            Schema::table('compras', function (Blueprint $table) {
                // restrictOnDelete: un período con compras no se puede borrar
                $table->foreignId('periodo_id')->nullable()->after('id')->constrained('periodos')->restrictOnDelete();
            });
        }

        if (! Schema::hasColumn('productos', 'factor_gastos')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->decimal('factor_gastos', 12, 8)->default(0)->after('precio_compra');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('productos', 'factor_gastos')) {
            Schema::table('productos', fn (Blueprint $table) => $table->dropColumn('factor_gastos'));
        }

        if (Schema::hasColumn('compras', 'periodo_id')) {
            Schema::table('compras', function (Blueprint $table) {
                $table->dropConstrainedForeignId('periodo_id');
            });
        }

        Schema::dropIfExists('gastos_periodo');
        Schema::dropIfExists('periodos');
    }
};
