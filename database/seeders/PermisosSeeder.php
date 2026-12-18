<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos por módulo y su asignación a los roles de la tienda.
 * Se puede ejecutar las veces que quieras: php artisan db:seed --class=PermisosSeeder
 * (SUPER ADMIN pasa siempre por la regla Gate::before de AppServiceProvider.)
 */
class PermisosSeeder extends Seeder
{
    public const PERMISOS = [
        'usuarios.gestionar', 'roles.gestionar', 'ajustes.gestionar',
        'categorias.gestionar', 'productos.gestionar',
        'inventario.ver', 'inventario.gestionar',
        'pedidos.gestionar', 'ventas.registrar', 'devoluciones.gestionar',
        'compras.gestionar', 'proveedores.gestionar',
        'finanzas.ver', 'finanzas.gestionar',
        'estadisticas.ver', 'reportes.ver', 'alertas.ver', 'bitacora.ver',
        'recibos.ver', 'recibos.gestionar',
        'envios.gestionar',
        'promociones.gestionar',
        'portada.gestionar',
        'simulacion.gestionar',
        'respaldos.gestionar',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISOS as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }

        // Los permisos recién creados deben estar visibles antes de asignarlos a los roles
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'SUPER ADMIN' => self::PERMISOS,
            'ADMINISTRADOR' => array_values(array_diff(self::PERMISOS, ['roles.gestionar', 'respaldos.gestionar'])),
            'VENDEDOR' => ['envios.gestionar', 'recibos.ver', 'recibos.gestionar', 'pedidos.gestionar', 'ventas.registrar', 'devoluciones.gestionar', 'inventario.ver', 'estadisticas.ver', 'alertas.ver'],
            'CONTABILIDAD' => ['recibos.ver', 'finanzas.ver', 'finanzas.gestionar', 'estadisticas.ver', 'reportes.ver', 'compras.gestionar', 'proveedores.gestionar', 'inventario.ver', 'alertas.ver'],
            'OPERADOR' => ['inventario.ver', 'inventario.gestionar', 'productos.gestionar', 'categorias.gestionar', 'compras.gestionar', 'proveedores.gestionar', 'alertas.ver'],
            'CLIENTE' => [],
        ];

        foreach ($roles as $nombre => $permisos) {
            Role::findOrCreate($nombre, 'web')->syncPermissions($permisos);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
