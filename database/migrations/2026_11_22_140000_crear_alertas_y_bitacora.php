<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertas', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 30);
            $table->string('prioridad', 10);                   // alta | media | baja
            $table->string('titulo');
            $table->text('mensaje')->nullable();
            $table->foreignId('producto_id')->nullable()->constrained('productos')->cascadeOnDelete();
            $table->foreignId('orden_id')->nullable()->constrained('ordens')->cascadeOnDelete();
            $table->timestamp('leida_at')->nullable();
            $table->timestamp('resuelta_at')->nullable();
            $table->timestamps();

            $table->index(['resuelta_at', 'prioridad']);
            $table->index(['tipo', 'producto_id']);
        });

        Schema::create('bitacora', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('modulo', 40);
            $table->string('accion', 60);
            $table->string('descripcion')->nullable();
            $table->string('ruta')->nullable();
            $table->string('metodo', 10)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['modulo', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora');
        Schema::dropIfExists('alertas');
    }
};
