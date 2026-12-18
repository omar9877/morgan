<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Configuración global: % de ganancia y tipo de cambio (moneda base por 1 USD)
        Schema::table('ajustes', function (Blueprint $table) {
            $table->decimal('porcentaje_ganancia', 5, 2)->default(30)->after('divisa');
            $table->decimal('tipo_cambio', 10, 4)->default(1)->after('porcentaje_ganancia');
        });

        // % propio del producto (si es null se usa el global)
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('porcentaje_ganancia', 5, 2)->nullable()->after('precio_compra');
        });

        // Costos adicionales por producto (flete, aduana, empaque, etc.)
        Schema::create('producto_costos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->onDelete('cascade');
            $table->string('concepto');
            $table->decimal('monto', 10, 2);
            $table->timestamps();
        });

        // Lo que se usó al vender, para que las ventas antiguas no cambien
        Schema::table('ordens', function (Blueprint $table) {
            $table->decimal('tipo_cambio', 10, 4)->nullable()->after('divisa');
        });

        Schema::table('detalle_ordens', function (Blueprint $table) {
            $table->decimal('costo', 10, 2)->nullable()->after('precio');
        });
    }

    public function down(): void
    {
        Schema::table('detalle_ordens', function (Blueprint $table) {
            $table->dropColumn('costo');
        });

        Schema::table('ordens', function (Blueprint $table) {
            $table->dropColumn('tipo_cambio');
        });

        Schema::dropIfExists('producto_costos');

        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('porcentaje_ganancia');
        });

        Schema::table('ajustes', function (Blueprint $table) {
            $table->dropColumn(['porcentaje_ganancia', 'tipo_cambio']);
        });
    }
};
