<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * - Puntos de entrega personal (La Paz / El Alto) con fotos y enlace de Google Maps.
 * - Entregas a domicilio con costo adicional (por ciudad y zona).
 * - Empresas de encomienda (flota / aérea) y sus tarifas por departamento.
 * - Precio de venta entero.
 * - Correcciones de integridad: llave foránea de ordens.usuario_id e índices de consulta.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------ Puntos de entrega personal
        if (! Schema::hasTable('puntos_entrega')) {
            Schema::create('puntos_entrega', function (Blueprint $table) {
                $table->id();
                $table->string('ciudad', 30);                    // La Paz | El Alto
                $table->string('zona', 80);                      // clasificación dentro de la ciudad
                $table->string('nombre', 120);
                $table->string('direccion', 255);
                $table->text('referencia')->nullable();
                $table->string('horario', 120)->nullable();
                $table->string('maps_url', 500)->nullable();     // enlace de Google Maps
                $table->boolean('activo')->default(true);
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();
                $table->index(['activo', 'ciudad', 'zona']);
            });
        }

        if (! Schema::hasTable('punto_entrega_imagenes')) {
            Schema::create('punto_entrega_imagenes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('punto_entrega_id')->constrained('puntos_entrega')->cascadeOnDelete();
                $table->string('imagen');
                $table->timestamps();
            });
        }

        // ------------------------------------------------------------------ Entregas a domicilio (costo adicional)
        if (! Schema::hasTable('tarifas_domicilio')) {
            Schema::create('tarifas_domicilio', function (Blueprint $table) {
                $table->id();
                $table->string('ciudad', 30);
                $table->string('zona', 80);
                $table->decimal('costo', 10, 2);                 // costo adicional por la entrega
                $table->string('tiempo', 80)->nullable();
                $table->string('descripcion', 255)->nullable();
                $table->boolean('activo')->default(true);
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();
                $table->index(['activo', 'ciudad', 'zona']);
            });
        }

        // ------------------------------------------------------------------ Encomiendas por flota y aéreas
        if (! Schema::hasTable('empresas_encomienda')) {
            Schema::create('empresas_encomienda', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 120);
                $table->string('tipo', 10);                      // flota | aerea
                $table->string('telefono', 60)->nullable();
                $table->string('direccion_origen', 255)->nullable(); // oficina o terminal donde se despacha
                $table->string('maps_url', 500)->nullable();
                $table->text('notas')->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
                $table->index(['activo', 'tipo']);
            });
        }

        if (! Schema::hasTable('tarifas_encomienda')) {
            Schema::create('tarifas_encomienda', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas_encomienda')->cascadeOnDelete();
                $table->string('departamento', 40);              // Bolivia: La Paz, Cochabamba, Santa Cruz...
                $table->string('ciudad_destino', 80)->nullable();
                $table->decimal('precio', 10, 2);
                $table->string('detalle', 120)->nullable();      // Ej.: "Paquete hasta 5 kg"
                $table->string('tiempo', 80)->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
                $table->index(['departamento', 'activo']);
            });
        }

        // ------------------------------------------------------------------ Precio de venta entero
        // Los precios existentes se redondean al entero más cercano. Los historiales y las ventas
        // ya hechas NO se tocan (conservan el precio con el que se vendió).
        DB::table('productos')->update(['precio_venta' => DB::raw('ROUND(precio_venta, 0)')]);

        // ------------------------------------------------------------------ Integridad
        // Borrar un usuario ya no puede arrastrar sus pedidos (historial de ventas): el pedido se conserva.
        try {
            Schema::table('ordens', function (Blueprint $table) {
                $table->dropForeign(['usuario_id']);
            });
            Schema::table('ordens', function (Blueprint $table) {
                $table->foreign('usuario_id')->references('id')->on('users')->nullOnDelete();
            });
        } catch (\Throwable $e) {
            Log::warning('No se pudo cambiar ordens.usuario_id a SET NULL (los usuarios se borran de forma lógica, el historial igual está protegido).', ['error' => $e->getMessage()]);
        }

        // Índices para los filtros del panel de pedidos y la tienda
        try {
            Schema::table('ordens', function (Blueprint $table) {
                $table->index(['estado_pago', 'estado_orden'], 'ordens_estados_index');
                $table->index('created_at', 'ordens_created_at_index');
            });
            Schema::table('productos', function (Blueprint $table) {
                $table->index(['stock', 'deleted_at'], 'productos_stock_deleted_index');
            });
        } catch (\Throwable $e) {
            Log::warning('No se crearon algunos índices (probablemente ya existen).', ['error' => $e->getMessage()]);
        }

        // ------------------------------------------------------------------ Permiso del módulo de envíos
        // Solo se agrega el permiso nuevo; no se tocan los permisos que ya personalizaste en otros roles.
        try {
            if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
                $permiso = \Spatie\Permission\Models\Permission::findOrCreate('envios.gestionar', 'web');
                foreach (['SUPER ADMIN', 'ADMINISTRADOR'] as $rol) {
                    \Spatie\Permission\Models\Role::where('name', $rol)->where('guard_name', 'web')->first()?->givePermissionTo($permiso);
                }
                app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            }
        } catch (\Throwable $e) {
            Log::warning('No se creó el permiso envios.gestionar: ejecuta php artisan db:seed --class=PermisosSeeder', ['error' => $e->getMessage()]);
        }
    }

    public function down(): void
    {
        foreach (['tarifas_encomienda', 'empresas_encomienda', 'tarifas_domicilio', 'punto_entrega_imagenes', 'puntos_entrega'] as $tabla) {
            Schema::dropIfExists($tabla);
        }

        try {
            Schema::table('ordens', function (Blueprint $table) {
                $table->dropIndex('ordens_estados_index');
                $table->dropIndex('ordens_created_at_index');
            });
            Schema::table('productos', function (Blueprint $table) {
                $table->dropIndex('productos_stock_deleted_index');
            });
        } catch (\Throwable $e) {
        }
    }
};
