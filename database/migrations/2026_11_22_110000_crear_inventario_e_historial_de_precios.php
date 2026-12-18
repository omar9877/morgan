<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->unsignedInteger('stock_minimo')->default(5);              // piso de unidades para alertar
            $table->unsignedSmallInteger('dias_reposicion')->default(7);      // días que tarda reponerlo
            $table->unsignedTinyInteger('estrellas')->nullable();             // 1-5; null = sin historial suficiente
            $table->decimal('puntaje_popularidad', 5, 2)->nullable();         // 0-100
            $table->decimal('venta_diaria', 8, 3)->default(0);                // unidades por día (últimos 30 días)
            $table->unsignedInteger('vendidas_90d')->default(0);
            $table->timestamp('metricas_at')->nullable();
        });

        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->string('tipo', 30);                       // ver App\Models\MovimientoInventario
            $table->integer('cantidad');                      // con signo: + entra, - sale
            $table->unsignedInteger('unidades');              // unidades afectadas (valor absoluto)
            $table->integer('stock_antes');
            $table->integer('stock_despues');
            $table->decimal('costo_unitario', 10, 2)->nullable();
            $table->string('motivo')->nullable();
            $table->string('origen_tipo', 30)->nullable();    // orden | compra | devolucion
            $table->unsignedBigInteger('origen_id')->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['producto_id', 'created_at']);
            $table->index(['tipo', 'created_at']);
            $table->index(['origen_tipo', 'origen_id']);
        });

        Schema::create('historial_precios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->decimal('precio_compra', 10, 2);
            $table->decimal('precio_venta', 10, 2);
            $table->string('motivo')->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Punto de partida del historial: el stock y los precios actuales
        $ahora = now();
        DB::table('productos')->orderBy('id')->chunkById(200, function ($productos) use ($ahora) {
            foreach ($productos as $p) {
                if ($p->stock > 0) {
                    DB::table('movimientos_inventario')->insert([
                        'producto_id' => $p->id, 'tipo' => 'inventario_inicial', 'cantidad' => $p->stock,
                        'unidades' => $p->stock, 'stock_antes' => 0, 'stock_despues' => $p->stock,
                        'costo_unitario' => $p->precio_compra, 'motivo' => 'Stock existente al activar el control de inventario',
                        'created_at' => $ahora, 'updated_at' => $ahora,
                    ]);
                }
                DB::table('historial_precios')->insert([
                    'producto_id' => $p->id, 'precio_compra' => $p->precio_compra, 'precio_venta' => $p->precio_venta,
                    'motivo' => 'Precio al activar el historial', 'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_precios');
        Schema::dropIfExists('movimientos_inventario');
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['stock_minimo', 'dias_reposicion', 'estrellas', 'puntaje_popularidad', 'venta_diaria', 'vendidas_90d', 'metricas_at']);
        });
    }
};
