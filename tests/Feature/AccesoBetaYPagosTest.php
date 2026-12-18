<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Support\Pagos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesoBetaYPagosTest extends TestCase
{
    use RefreshDatabase;

    private function ajuste(): void
    {
        Ajuste::create([
            'nombre' => 'Tienda', 'descripcion' => 'd', 'sucursal' => 'M', 'direccion' => 'c', 'telefono' => '7',
            'logo' => 'l.jpg', 'imagen_login' => 'i.jpg', 'email' => 'a@b.com', 'divisa' => 'Bs', 'pagina_web' => 'w',
        ]);
    }

    public function test_sin_clave_beta_el_sitio_es_publico(): void
    {
        $this->ajuste();
        config(['tienda.beta_clave' => null]);

        $this->get('/')->assertOk();
    }

    public function test_con_clave_beta_hay_que_escribir_el_codigo(): void
    {
        $this->ajuste();
        config(['tienda.beta_clave' => 'codigo-beta']);

        $this->get('/')->assertRedirect(route('beta.acceso'));
        $this->get('/beta-acceso')->assertOk()->assertSee('versión beta');
        $this->post('/beta-acceso', ['codigo' => 'mal'])->assertSessionHasErrors('codigo');
        $this->get('/')->assertRedirect(route('beta.acceso'));

        $this->post('/beta-acceso', ['codigo' => 'codigo-beta'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/up')->assertOk();
    }

    public function test_paypal_solo_se_ofrece_con_credenciales(): void
    {
        config(['paypal.mode' => 'live', 'paypal.live.client_id' => '', 'paypal.live.client_secret' => '']);
        $this->assertFalse(Pagos::paypalDisponible());

        config(['paypal.live.client_id' => 'abc', 'paypal.live.client_secret' => 'def']);
        $this->assertTrue(Pagos::paypalDisponible());
    }
}
