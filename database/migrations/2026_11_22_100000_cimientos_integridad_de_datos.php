<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Cimientos: protege el historial de ventas y deja las órdenes listas para
 * inventario, finanzas y estadísticas.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Borrado lógico: un producto o categoría eliminados no destruyen las ventas
        Schema::table('productos', function (Blueprint $table) {
            $table->softDeletes();
        });
        Schema::table('categorias', function (Blueprint $table) {
            $table->softDeletes();
        });

        // 2) Campos nuevos en las órdenes
        Schema::table('ordens', function (Blueprint $table) {
            $table->decimal('total_base', 12, 2)->nullable()->after('total');           // total en la moneda base (Bs)
            $table->timestamp('pagado_at')->nullable()->after('estado_pago');             // cuándo se confirmó el pago
            $table->string('origen', 20)->default('web')->after('metodo_pago');          // web | mostrador
            $table->string('cliente_nombre')->nullable()->after('usuario_id');            // ventas de mostrador
            $table->decimal('monto_pagado', 12, 2)->nullable();                           // lo que declaró el cliente (QR)
            $table->string('comprobante')->nullable();                                    // foto del comprobante (QR)
            $table->timestamp('vence_at')->nullable();                                    // vencimiento del pedido QR pendiente
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
        });

        // Las ventas de mostrador no tienen cuenta de cliente
        Schema::table('ordens', function (Blueprint $table) {
            $table->unsignedBigInteger('usuario_id')->nullable()->change();
        });

        // 3) Relleno de las órdenes existentes
        $totales = DB::table('detalle_ordens')
            ->selectRaw('orden_id, SUM(precio * cantidad) as t')
            ->groupBy('orden_id')
            ->pluck('t', 'orden_id');

        DB::table('ordens')->orderBy('id')->chunkById(200, function ($ordenes) use ($totales) {
            foreach ($ordenes as $orden) {
                $completada = $orden->estado_pago === 'COMPLETED';
                DB::table('ordens')->where('id', $orden->id)->update([
                    'total_base' => round((float) ($totales[$orden->id] ?? $orden->total), 2),
                    'pagado_at' => $completada ? ($orden->verificado_at ?? $orden->created_at) : null,
                ]);
            }
        });

        // 4) Sin duplicados en carrito y favoritos, y que no puedan volver a aparecer
        foreach (['carritos', 'producto_favoritos'] as $tabla) {
            DB::statement("DELETE FROM {$tabla} WHERE id NOT IN (SELECT id FROM (SELECT MIN(id) AS id FROM {$tabla} GROUP BY usuario_id, producto_id) t)");
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                $table->unique(['usuario_id', 'producto_id'], $tabla . '_usuario_producto_unique');
            });
        }

        // 5) La misma referencia de pago no puede repetirse (ni a nivel de base de datos)
        try {
            Schema::table('ordens', function (Blueprint $table) {
                $table->unique(['metodo_pago', 'transaccion_id'], 'ordens_metodo_transaccion_unique');
            });
        } catch (\Throwable $e) {
            Log::warning('No se creó el índice único de referencias: hay referencias repetidas en ordens. Corrígelas y vuelve a crearlo.', ['error' => $e->getMessage()]);
        }

        // 6) Una categoría o producto con ventas ya no puede borrarse "en cascada"
        try {
            Schema::table('productos', function (Blueprint $table) {
                $table->dropForeign(['categoria_id']);
                $table->foreign('categoria_id')->references('id')->on('categorias')->restrictOnDelete();
            });
            Schema::table('detalle_ordens', function (Blueprint $table) {
                $table->dropForeign(['producto_id']);
                $table->foreign('producto_id')->references('id')->on('productos')->restrictOnDelete();
            });
        } catch (\Throwable $e) {
            Log::warning('No se pudieron cambiar las claves foráneas a RESTRICT (el borrado lógico igual protege el historial).', ['error' => $e->getMessage()]);
        }
    }

    public function down(): void
    {
        Schema::table('ordens', function (Blueprint $table) {
            $table->dropUnique('ordens_metodo_transaccion_unique');
        });
        foreach (['carritos', 'producto_favoritos'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                $table->dropUnique($tabla . '_usuario_producto_unique');
            });
        }
        Schema::table('ordens', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registrado_por');
            $table->dropColumn(['total_base', 'pagado_at', 'origen', 'cliente_nombre', 'monto_pagado', 'comprobante', 'vence_at']);
        });
        Schema::table('categorias', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('productos', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};
