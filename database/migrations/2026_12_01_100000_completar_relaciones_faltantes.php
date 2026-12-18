<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Completa las llaves foráneas que faltaban en columnas que ya se usan como relaciones:
 * sin ellas, borrar una promoción, un cupón o un producto podía dejar registros apuntando a algo que ya no existe.
 * Antes de crear cada llave se limpian los registros huérfanos (se anulan o se eliminan según corresponda).
 */
return new class extends Migration
{
    /** [tabla, columna, tabla_destino, qué hacer al borrar el destino, huérfanos: 'null' o 'borrar'] */
    private function relaciones(): array
    {
        return [
            ['categorias', 'producto_destacado_id', 'productos', 'set null', 'null'],
            ['detalle_ordens', 'promocion_id', 'promociones', 'set null', 'null'],
            ['ordens', 'cupon_id', 'cupones', 'set null', 'null'],
            ['cupon_usos', 'orden_id', 'ordens', 'cascade', 'borrar'],
            ['cupon_usos', 'usuario_id', 'users', 'set null', 'null'],
        ];
    }

    public function up(): void
    {
        foreach ($this->relaciones() as [$tabla, $columna, $destino, $alBorrar, $huerfanos]) {
            if (! Schema::hasTable($tabla) || ! Schema::hasColumn($tabla, $columna) || $this->tieneLlave($tabla, $columna)) {
                continue;
            }

            $sinDestino = DB::table($tabla)->whereNotNull($columna)->whereNotIn($columna, DB::table($destino)->select('id'));

            if ($huerfanos === 'borrar') {
                $sinDestino->delete();
            } else {
                $sinDestino->update([$columna => null]);
            }

            Schema::table($tabla, function (Blueprint $table) use ($columna, $destino, $alBorrar) {
                $llave = $table->foreign($columna)->references('id')->on($destino);
                $alBorrar === 'cascade' ? $llave->cascadeOnDelete() : $llave->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->relaciones() as [$tabla, $columna]) {
            if (Schema::hasTable($tabla) && $this->tieneLlave($tabla, $columna)) {
                Schema::table($tabla, fn (Blueprint $table) => $table->dropForeign([$columna]));
            }
        }
    }

    private function tieneLlave(string $tabla, string $columna): bool
    {
        foreach (Schema::getForeignKeys($tabla) as $llave) {
            if (in_array($columna, $llave['columns'], true)) {
                return true;
            }
        }

        return false;
    }
};
