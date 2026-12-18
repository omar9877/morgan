<?php

use App\Support\Ubicaciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- País del cliente (el departamento ya existía en users)
        Schema::table('users', function (Blueprint $table) {
            $table->string('pais', 2)->nullable()->after('telefono');
        });

        // ---- Destino y descuentos de cada pedido
        Schema::table('ordens', function (Blueprint $table) {
            $table->string('pais', 2)->nullable()->after('direccion_envio');
            $table->string('departamento', 40)->nullable()->after('pais');
            $table->unsignedBigInteger('cupon_id')->nullable()->after('departamento');
            $table->string('cupon_codigo', 40)->nullable()->after('cupon_id');
            $table->decimal('descuento_total', 10, 2)->default(0)->after('cupon_codigo');
            $table->index(['pais', 'departamento']);
        });

        // ---- Precio de lista y promoción aplicada en cada línea (el campo "precio" ya es el precio final pagado)
        Schema::table('detalle_ordens', function (Blueprint $table) {
            $table->decimal('precio_lista', 10, 2)->nullable()->after('precio');
            $table->unsignedBigInteger('promocion_id')->nullable()->after('precio_lista');
        });

        // ---- Descuentos y promociones (se aplican solos a los productos elegidos)
        Schema::create('promociones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('clase', 12)->default('descuento'); // descuento | promocion
            $table->string('descripcion', 255)->nullable();
            $table->string('tipo', 12)->default('porcentaje'); // porcentaje | monto
            $table->decimal('valor', 10, 2);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->index(['activa', 'fecha_inicio', 'fecha_fin']);
        });

        Schema::create('promocion_producto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promocion_id')->constrained('promociones')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->unique(['promocion_id', 'producto_id']);
        });

        // ---- Cupones con código
        Schema::create('cupones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->string('tipo', 12)->default('porcentaje'); // porcentaje | monto
            $table->decimal('valor', 10, 2);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('usos_maximos')->nullable();     // null = sin límite
            $table->unsignedInteger('usos_por_usuario')->nullable(); // null = sin límite
            $table->decimal('monto_minimo', 10, 2)->nullable();
            $table->string('aplica_a', 12)->default('todos');        // todos | productos
            $table->boolean('solo_primera_compra')->default(false);
            $table->boolean('excluir_en_oferta')->default(false);    // no se suma a productos que ya tienen descuento
            $table->unsignedInteger('usos_count')->default(0);
            $table->timestamps();
        });

        Schema::create('cupon_producto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cupon_id')->constrained('cupones')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->unique(['cupon_id', 'producto_id']);
        });

        Schema::create('cupon_usos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cupon_id')->constrained('cupones')->cascadeOnDelete();
            $table->unsignedBigInteger('orden_id');
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->decimal('monto', 10, 2)->default(0);
            $table->timestamps();
            $table->unique(['cupon_id', 'orden_id']);
            $table->index('usuario_id');
        });

        // ---- Visitas a la tienda (una por visitante y día) para las estadísticas geográficas
        Schema::create('visitas', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('sesion', 64);
            $table->string('pais', 2)->nullable();
            $table->string('departamento', 40)->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('origen', 12)->default('declarada'); // perfil | declarada | red | desconocida
            $table->timestamps();
            $table->unique(['fecha', 'sesion']);
            $table->index(['fecha', 'pais', 'departamento']);
        });

        $this->completarDatosAnteriores();
    }

    /** Pedidos y clientes anteriores: se deduce el destino con lo que ya estaba guardado. */
    private function completarDatosAnteriores(): void
    {
        $departamentos = array_keys(Ubicaciones::departamentos());

        // Clientes que ya tenían departamento: Bolivia
        DB::table('users')->whereNotNull('departamento')->where('departamento', '!=', '')->whereNull('pais')->update(['pais' => 'BO']);

        $normalizar = fn (string $t) => mb_strtolower(strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u']));

        DB::table('ordens')->orderBy('id')->select(['id', 'usuario_id', 'direccion_envio', 'origen'])->chunkById(200, function ($ordenes) use ($departamentos, $normalizar) {
            foreach ($ordenes as $orden) {
                $texto = $normalizar((string) $orden->direccion_envio);
                $encontrado = null;

                foreach ($departamentos as $departamento) {
                    if ($texto !== '' && str_contains($texto, $normalizar($departamento))) {
                        $encontrado = $departamento;
                        break;
                    }
                }

                if (! $encontrado && $orden->usuario_id) {
                    $encontrado = DB::table('users')->where('id', $orden->usuario_id)->value('departamento') ?: null;
                }

                if (! $encontrado && $orden->origen === 'mostrador') {
                    $encontrado = 'La Paz';
                }

                if ($encontrado) {
                    DB::table('ordens')->where('id', $orden->id)->update(['pais' => 'BO', 'departamento' => $encontrado]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitas');
        Schema::dropIfExists('cupon_usos');
        Schema::dropIfExists('cupon_producto');
        Schema::dropIfExists('cupones');
        Schema::dropIfExists('promocion_producto');
        Schema::dropIfExists('promociones');

        Schema::table('detalle_ordens', function (Blueprint $table) {
            $table->dropColumn(['precio_lista', 'promocion_id']);
        });

        Schema::table('ordens', function (Blueprint $table) {
            $table->dropIndex(['pais', 'departamento']);
            $table->dropColumn(['pais', 'departamento', 'cupon_id', 'cupon_codigo', 'descuento_total']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pais');
        });
    }
};
