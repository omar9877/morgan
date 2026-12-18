<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\DetalleOrden;
use App\Models\EnvioRecibo;
use App\Models\Orden;
use App\Models\Producto;
use App\Models\Recibo;
use App\Models\User;
use App\Services\ReciboService;
use Database\Seeders\PermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecibosFormatosTest extends TestCase
{
    use RefreshDatabase;

    protected function ventaPagada(): Orden
    {
        Ajuste::create([
            'nombre' => 'Tienda', 'descripcion' => 'd', 'sucursal' => 'M', 'direccion' => 'Calle 1', 'telefono' => '70000000',
            'logo' => 'l.jpg', 'imagen_login' => 'i.jpg', 'email' => 'a@b.com', 'divisa' => 'Bs', 'pagina_web' => 'w',
        ]);
        $cliente = User::factory()->create(['telefono' => '62275833']);
        $categoria = Categoria::create(['nombre' => 'Audífonos', 'slug' => 'audifonos']);
        $producto = Producto::create([
            'categoria_id' => $categoria->id, 'nombre' => 'Audífonos bluetooth', 'codigo' => 'C-1',
            'descripcion_corta' => 'c', 'descripcion_larga' => 'c', 'precio_compra' => 50, 'precio_venta' => 100, 'stock' => 5,
        ]);
        $orden = Orden::create([
            'usuario_id' => $cliente->id, 'total' => 200, 'divisa' => 'Bs', 'metodo_pago' => 'QR',
            'estado_pago' => Orden::PAGO_COMPLETADO, 'estado_orden' => 'Procesando', 'transaccion_id' => 'T-1', 'direccion_envio' => 'Calle 2',
        ]);
        DetalleOrden::create(['orden_id' => $orden->id, 'producto_id' => $producto->id, 'cantidad' => 2, 'precio' => 100, 'costo' => 50]);

        return $orden;
    }

    /** El error de la captura: "Column 'intentos' cannot be null" al emitir el recibo con el correo sin configurar. */
    public function test_emitir_recibo_con_correo_sin_configurar_no_falla_ni_deja_alerta(): void
    {
        config(['mail.default' => 'log']);
        $orden = $this->ventaPagada();

        $recibo = app(ReciboService::class)->emitirYNotificar($orden);

        $this->assertNotNull($recibo);
        $envios = EnvioRecibo::where('recibo_id', $recibo->id)->get();
        $this->assertCount(2, $envios);
        $this->assertTrue($envios->every(fn ($e) => $e->estado === EnvioRecibo::NO_CONFIGURADO && $e->intentos === 0));
    }

    public function test_los_tres_formatos_se_ven_y_generan_pdf(): void
    {
        config(['mail.default' => 'log']);
        $orden = $this->ventaPagada();
        $recibo = app(ReciboService::class)->emitirYNotificar($orden);

        $this->seed(PermisosSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('SUPER ADMIN'), 'personal');

        $this->get(route('admin.recibos.ver', $recibo->id))->assertOk()->assertSee('Carta')->assertSee('Ticket térmico 80 mm');
        $this->get(route('admin.recibos.ver', ['id' => $recibo->id, 'formato' => 'termica80']))->assertOk()->assertSee('TOTAL Bs')->assertSee('Audífonos bluetooth');
        $this->get(route('admin.recibos.imprimir', ['id' => $recibo->id, 'formato' => 'termica58']))->assertOk()->assertSee('window.print', false);
        $this->get(route('admin.recibos.ver', ['id' => $recibo->id, 'formato' => 'inventado']))->assertOk()->assertSee('RECIBO'); // cae en carta

        foreach (['carta', 'termica80', 'termica58'] as $formato) {
            $r = $this->get(route('admin.recibos.pdf', ['id' => $recibo->id, 'formato' => $formato]));
            $r->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $r->getContent());
        }

        $this->get(route('admin.recibos.index'))->assertOk()->assertSee('Formato de impresión');
    }

    public function test_cliente_imprime_su_recibo_en_ticket(): void
    {
        config(['mail.default' => 'log']);
        $orden = $this->ventaPagada();
        $recibo = app(ReciboService::class)->emitirYNotificar($orden);

        $this->actingAs(User::find($orden->usuario_id))
            ->get(route('web.recibos.imprimir', ['id' => $recibo->id, 'formato' => 'termica80']))->assertOk()->assertSee('Ticket');
    }

    public function test_enviar_por_whatsapp_sin_api_abre_el_chat_del_cliente(): void
    {
        config(['mail.default' => 'log', 'tienda.whatsapp.token' => null, 'tienda.whatsapp.phone_id' => null]);
        $orden = $this->ventaPagada();
        $recibo = app(ReciboService::class)->emitirYNotificar($orden);

        $this->seed(PermisosSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('SUPER ADMIN'), 'personal');

        $r = $this->post(route('admin.recibos.reenviar', $recibo->id), ['canal' => 'whatsapp']);
        $r->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/59162275833?text=', $r->headers->get('Location'));
        $this->assertStringContainsString(rawurlencode($recibo->numero), $r->headers->get('Location'));
    }
}
