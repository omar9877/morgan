<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordens', function (Blueprint $table) {
            // Cómo pagó el cliente. Las órdenes que ya existen eran de PayPal.
            $table->string('metodo_pago')->default('PayPal')->after('divisa');

            // Quién verificó el pago (pago con QR), cuándo, y el motivo si se rechazó
            $table->foreignId('verificado_por')->nullable()->after('direccion_envio')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('verificado_at')->nullable()->after('verificado_por');
            $table->text('nota_admin')->nullable()->after('verificado_at');
        });
    }

    public function down(): void
    {
        Schema::table('ordens', function (Blueprint $table) {
            $table->dropForeign(['verificado_por']);
            $table->dropColumn(['metodo_pago', 'verificado_por', 'verificado_at', 'nota_admin']);
        });
    }
};
