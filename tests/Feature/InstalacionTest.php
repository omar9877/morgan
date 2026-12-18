<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InstalacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_db_seed_crea_admin_roles_y_ajustes_con_whatsapp(): void
    {
        config([
            'tienda.admin.email' => 'admin@prueba.com',
            'tienda.admin.password' => 'ClaveSegura123',
            'tienda.whatsapp_numero' => '59162275833',
        ]);

        $this->seed();
        $this->seed(); // se puede repetir sin duplicar nada

        $this->assertSame(1, User::where('email', 'admin@prueba.com')->count());
        $this->assertTrue(User::where('email', 'admin@prueba.com')->first()->hasRole('SUPER ADMIN'));
        $this->assertSame(1, Ajuste::count());
        $this->assertSame('https://wa.me/59162275833?text=' . rawurlencode('Hola, quisiera hacer una consulta sobre mi pedido.'), Ajuste::first()->whatsappUrl());

        $this->get('/')->assertOk();
    }

    public function test_relaciones_que_faltaban_ahora_tienen_llave_foranea(): void
    {
        $esperadas = [
            'categorias' => 'producto_destacado_id',
            'detalle_ordens' => 'promocion_id',
            'ordens' => 'cupon_id',
            'cupon_usos' => 'orden_id',
        ];

        foreach ($esperadas as $tabla => $columna) {
            $columnas = collect(Schema::getForeignKeys($tabla))->pluck('columns')->flatten()->all();
            $this->assertContains($columna, $columnas, "$tabla.$columna sin llave foránea");
        }
    }
}
