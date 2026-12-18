<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Datos del cliente para precargar el envío en el carrito y mostrarlos en su perfil
        Schema::table('users', function (Blueprint $table) {
            $table->string('telefono', 30)->nullable()->after('email');
            $table->string('departamento', 40)->nullable()->after('telefono');
            $table->string('direccion')->nullable()->after('departamento');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['telefono', 'departamento', 'direccion']);
        });
    }
};
