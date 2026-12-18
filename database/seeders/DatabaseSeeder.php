<?php

namespace Database\Seeders;

use App\Models\Ajuste;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    // OJO: no usar WithoutModelEvents aquí. Con ese trait, Spatie no refresca su caché de permisos
    // y "php artisan db:seed" falla con "There is no permission named ...".

    /**
     * Instalación inicial. Se puede ejecutar más de una vez: no duplica nada.
     * Define ADMIN_EMAIL, ADMIN_PASSWORD y TIENDA_WHATSAPP en el archivo .env antes de ejecutarlo.
     */
    public function run(): void
    {
        foreach (['SUPER ADMIN', 'ADMINISTRADOR', 'VENDEDOR', 'CONTABILIDAD', 'OPERADOR', 'CLIENTE'] as $rol) {
            Role::findOrCreate($rol, 'web');
        }

        $this->call(PermisosSeeder::class);

        $correo = config('tienda.admin.email');
        $clave = config('tienda.admin.password');

        if (blank($correo) || blank($clave)) {
            $this->command?->warn('Falta ADMIN_EMAIL o ADMIN_PASSWORD en el .env: no se creó el super administrador.');
        } elseif (! User::where('email', $correo)->exists()) {
            User::create([
                'name' => config('tienda.admin.nombre', 'Super Admin'),
                'email' => $correo,
                'password' => Hash::make($clave),
            ])->assignRole('SUPER ADMIN');
        }

        // Datos del negocio: se editan después en Admin > Ajustes
        if (! Ajuste::query()->exists()) {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
            $numero = preg_replace('/\D+/', '', (string) config('tienda.whatsapp_numero'));

            Ajuste::create([
                'nombre' => 'MORGAN TECHNOLOGY',
                'descripcion' => 'Venta de audífonos y celulares de segunda mano',
                'sucursal' => 'Matriz',
                'direccion' => 'La Paz - El Alto, Bolivia',
                'telefono' => $numero !== '' ? substr($numero, -8) : '00000000',
                'logo' => 'logos/5a6de256e830c75b1f35a246bf3d9cfc.jpg',
                'imagen_login' => 'imagenes_login/7RRLT24IJ5FMVFJDWAGECRIKOY.jpg',
                'email' => $correo ?: 'tienda@' . $host,
                'divisa' => 'Bs',
                'pagina_web' => $host,
                'whatsapp' => $numero !== '' ? $numero : null,
                'whatsapp_mensaje' => $numero !== '' ? 'Hola, quisiera hacer una consulta sobre mi pedido.' : null,
            ]);
        }
    }
}
