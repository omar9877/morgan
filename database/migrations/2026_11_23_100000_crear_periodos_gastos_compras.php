<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Período de costos (cada 30 días): agrupa compras y gastos, y guarda los factores para auditoría
        // hasTable: MySQL no deshace los CREATE TABLE si una migración falla a medias;
        // así se puede volver a ejecutar sin errores de "table already exists".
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
        });
        }

        // Gastos del período: 'viaje' (transporte, taxi...) o 'fijo' (alquiler, internet...)
        if (! Schema::hasTable('gastos_periodo')) {
        Schema::create('gastos_periodo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('periodos')->cascadeOnDelete();
            $table->string('tipo', 10); // viaje | fijo
            $table->string('concepto', 100);
            $table->decimal('monto', 12, 2);
            $table->timestamps();
        });
        }

        // Compras (lotes) del período. costo_unitario = costo_compra con los gastos ya repartidos.
        // restrictOnDelete: un producto con compras no se puede borrar (rompería los totales del período).
        if (! Schema::hasTable('compras')) {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('periodos')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->unsignedInteger('unidades');
            $table->decimal('costo_compra', 12, 4);
            $table->decimal('costo_unitario', 12, 4)->nullable();
            $table->timestamps();

            $table->index(['producto_id', 'periodo_id']);
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
        Schema::dropIfExists('gastos_periodo');
        Schema::dropIfExists('periodos');
    }
};