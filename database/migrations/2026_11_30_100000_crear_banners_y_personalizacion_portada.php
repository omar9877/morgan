<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fase 2 del rediseño: banners, configuración de la portada y fotos del sitio. Tablas nuevas; no toca las existentes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('titulo')->nullable();
            $table->string('descripcion', 500)->nullable();
            $table->string('texto_boton', 60)->nullable();
            // ninguno | producto | categoria | descuentos | promociones | url
            $table->string('enlace_tipo', 20)->default('ninguno');
            $table->string('enlace_valor', 500)->nullable();
            $table->string('imagen_escritorio');
            $table->string('imagen_movil')->nullable();
            $table->unsignedSmallInteger('duracion_segundos')->default(6);
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->dateTime('publicar_desde')->nullable();
            $table->dateTime('publicar_hasta')->nullable();
            $table->timestamps();
        });

        // Clave/valor en JSON: secciones (orden y visibilidad), beneficios, acerca, redes
        Schema::create('portada_config', function (Blueprint $table) {
            $table->id();
            $table->string('clave')->unique();
            $table->longText('valor')->nullable();
            $table->timestamps();
        });

        // Fotos de "Acerca de nosotros" y de la galería de redes sociales
        Schema::create('portada_fotos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20);              // acerca | redes
            $table->string('imagen');
            $table->string('descripcion')->nullable();
            $table->string('enlace', 500)->nullable(); // solo redes: publicación a la que lleva
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
            $table->index(['tipo', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portada_fotos');
        Schema::dropIfExists('portada_config');
        Schema::dropIfExists('banners');
    }
};
