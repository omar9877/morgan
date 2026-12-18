<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ajustes', function (Blueprint $table) {
            $table->string('whatsapp')->nullable()->after('pagina_web');
            $table->string('whatsapp_mensaje')->nullable()->after('whatsapp');
        });
    }

    public function down(): void
    {
        Schema::table('ajustes', function (Blueprint $table) {
            $table->dropColumn(['whatsapp', 'whatsapp_mensaje']);
        });
    }
};
