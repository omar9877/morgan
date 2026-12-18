<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El costo de las devoluciones se guarda con 4 decimales, igual que el de las ventas (detalle_ordens.costo). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('devolucion_detalles') && Schema::hasColumn('devolucion_detalles', 'costo')) {
            Schema::table('devolucion_detalles', function (Blueprint $table) {
                $table->decimal('costo', 12, 4)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('devolucion_detalles') && Schema::hasColumn('devolucion_detalles', 'costo')) {
            Schema::table('devolucion_detalles', function (Blueprint $table) {
                $table->decimal('costo', 10, 2)->nullable()->change();
            });
        }
    }
};
