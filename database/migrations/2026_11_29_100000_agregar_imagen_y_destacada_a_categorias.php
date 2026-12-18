<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1 del rediseño de la portada.
 * Las categorías no tenían foto propia: se agregan campos NUEVOS y opcionales.
 * No se toca ninguna relación ni dato existente (categorías ↔ productos queda igual).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            // Foto personalizada de la categoría (ruta en el disco "public", carpeta categorias/)
            $table->string('imagen')->nullable()->after('descripcion');
            // Producto cuya foto se usa en el círculo de la tarjeta grande (opcional)
            $table->unsignedBigInteger('producto_destacado_id')->nullable()->after('imagen');
            // Si la categoría sale en las tarjetas grandes de la portada
            $table->boolean('destacada')->default(false)->after('producto_destacado_id');
        });
    }

    public function down(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropColumn(['imagen', 'producto_destacado_id', 'destacada']);
        });
    }
};
