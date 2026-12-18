<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simulación: tablas PROPIAS (prefijo sim_), separadas de las ventas reales.
 * Ninguna tiene relación con ordens, movimientos_inventario, compras ni finanzas, y producto_id solo se
 * guarda como referencia informativa (sin llave foránea) para que borrar la simulación nunca toque datos reales.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_corridas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('politica', 20);                     // política mostrada en el detalle día por día
            $table->unsignedSmallInteger('dias');
            $table->unsignedSmallInteger('replicas');
            $table->unsignedInteger('semilla');
            $table->json('parametros');                          // todos los parámetros usados (para repetir el experimento)
            $table->json('productos');                           // foto de los productos al momento de simular
            $table->json('resultados');                          // políticas, diferencias, cola, riesgo
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sim_dias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('corrida_id')->constrained('sim_corridas')->cascadeOnDelete();
            $table->unsignedSmallInteger('dia');
            $table->date('fecha');
            $table->boolean('vivo')->default(false);             // ¿hubo transmisión en vivo ese día?
            $table->decimal('multiplicador', 8, 3)->default(0);
            $table->unsignedInteger('demanda')->default(0);
            $table->unsignedInteger('vendidas')->default(0);
            $table->unsignedInteger('perdidas')->default(0);
            $table->decimal('ingreso', 12, 2)->default(0);
            $table->decimal('costo', 12, 2)->default(0);
            $table->decimal('valor_inventario', 12, 2)->default(0);
            $table->index(['corrida_id', 'dia']);
        });

        Schema::create('sim_ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('corrida_id')->constrained('sim_corridas')->cascadeOnDelete();
            $table->unsignedSmallInteger('dia');
            $table->date('fecha');
            $table->unsignedBigInteger('producto_id')->nullable(); // solo referencia, sin llave foránea
            $table->string('producto', 255);
            $table->unsignedInteger('demanda')->default(0);
            $table->unsignedInteger('vendidas')->default(0);
            $table->unsignedInteger('perdidas')->default(0);        // demanda no atendida por falta de stock
            $table->unsignedInteger('qr_vencidas')->default(0);     // reservas por QR que nunca se pagaron
            $table->integer('stock_final')->default(0);
            $table->decimal('ingreso', 12, 2)->default(0);
            $table->decimal('costo', 12, 2)->default(0);
            $table->index(['corrida_id', 'dia']);
            $table->index(['corrida_id', 'producto_id']);
        });

        Schema::create('sim_compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('corrida_id')->constrained('sim_corridas')->cascadeOnDelete();
            $table->unsignedBigInteger('producto_id')->nullable();
            $table->string('producto', 255);
            $table->unsignedSmallInteger('dia_pedido');
            $table->date('fecha_pedido');
            $table->unsignedSmallInteger('dia_llegada');
            $table->date('fecha_llegada');
            $table->unsignedInteger('cantidad');
            $table->decimal('costo_total', 12, 2)->default(0);
            $table->index(['corrida_id', 'dia_pedido']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_compras');
        Schema::dropIfExists('sim_ventas');
        Schema::dropIfExists('sim_dias');
        Schema::dropIfExists('sim_corridas');
    }
};
