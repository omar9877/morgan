<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Banner;
use App\Models\PortadaConfig;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortadaTest extends TestCase
{
    use RefreshDatabase;

    /** La tabla ajustes exige todos estos campos (NOT NULL), por eso se llenan todos. */
    private function ajuste(array $extra = []): Ajuste
    {
        return Ajuste::create($extra + [
            'nombre' => 'Tienda Prueba',
            'descripcion' => 'Audífonos y celulares de segunda mano',
            'sucursal' => 'Matriz',
            'direccion' => 'Calle 1',
            'telefono' => '70000000',
            'logo' => 'logos/prueba.jpg',
            'imagen_login' => 'imagenes_login/prueba.jpg',
            'email' => 'tienda@prueba.com',
            'divisa' => 'Bs',
            'pagina_web' => 'www.prueba.com',
        ]);
    }

    private function tienda(): array
    {
        $this->ajuste();
        $categoria = Categoria::create(['nombre' => 'Audífonos', 'slug' => 'audifonos']);
        $producto = Producto::create([
            'categoria_id' => $categoria->id, 'nombre' => 'Audífonos bluetooth', 'codigo' => 'C-1',
            'descripcion_corta' => 'Audífono', 'descripcion_larga' => 'Audífonos bluetooth',
            'precio_compra' => 100, 'precio_venta' => 150, 'stock' => 5,
        ]);
        $producto->imagenes()->create(['imagen' => 'productos/audifono.jpg']);

        return [$categoria, $producto];
    }

    public function test_la_portada_carga_con_nuevos_y_sin_categorias_circulares(): void
    {
        $this->tienda();

        $this->get('/')
            ->assertOk()
            ->assertSee('Nuevos productos')
            ->assertDontSee('rueda__lista', false)
            ->assertDontSee('cat-card', false)
            ->assertDontSee('accesos__lista', false);
    }

    public function test_pagina_categorias_muestra_todas_con_tarjeta_grande_incluso_vacias(): void
    {
        $this->tienda();
        Categoria::create(['nombre' => 'Escape', 'slug' => 'escape']);

        $this->get('/categorias')
            ->assertOk()
            ->assertSee('cat-card__circulo', false)
            ->assertSee('Audífonos')
            ->assertSee('Escape')
            ->assertSee('Sin productos por ahora')
            ->assertSee('storage/productos/audifono.jpg', false);
    }

    public function test_productos_y_categoria_muestran_selector_circular(): void
    {
        $this->tienda();

        $this->get('/productos')->assertOk()->assertSee('rueda__lista', false)->assertSee('Audífonos');
        $this->get('/categoria/audifonos')->assertOk()->assertSee('is-activa', false);
    }

    public function test_mas_vendidos_se_oculta_si_no_hay_ventas_reales(): void
    {
        $this->tienda();

        $this->get('/')->assertOk()->assertDontSee('Los más vendidos');
    }

    public function test_mas_vendidos_aparece_con_ventas_reales(): void
    {
        [, $producto] = $this->tienda();
        $producto->forceFill(['vendidas_90d' => 4])->save();

        $this->get('/')->assertOk()->assertSee('Los más vendidos');
    }

    public function test_la_portada_no_se_rompe_sin_productos(): void
    {
        $this->ajuste(['descripcion' => '']);

        $this->get('/')->assertOk()->assertSee('Estamos preparando el catálogo');
    }

    public function test_categoria_sin_foto_propia_usa_la_foto_de_su_producto(): void
    {
        [$categoria] = $this->tienda();

        $this->get('/')->assertOk()->assertSee('storage/productos/audifono.jpg', false);
    }

    public function test_banner_vigente_aparece_y_el_programado_no(): void
    {
        $this->tienda();
        Banner::create(['titulo' => 'Oferta de audifonos', 'imagen_escritorio' => 'banners/a.jpg', 'activo' => true]);
        Banner::create(['titulo' => 'Banner futuro', 'imagen_escritorio' => 'banners/b.jpg', 'activo' => true, 'publicar_desde' => now()->addDay()]);
        Banner::create(['titulo' => 'Banner apagado', 'imagen_escritorio' => 'banners/c.jpg', 'activo' => false]);

        $this->get('/')->assertOk()
            ->assertSee('Oferta de audifonos')
            ->assertDontSee('Banner futuro')
            ->assertDontSee('Banner apagado');
    }

    public function test_seccion_oculta_desde_el_admin_no_se_muestra(): void
    {
        $this->tienda();
        PortadaConfig::guardar('secciones', [
            ['clave' => 'nuevos', 'visible' => false],
            ['clave' => 'banners', 'visible' => true],
        ]);

        $this->get('/')->assertOk()->assertDontSee('Nuevos productos');
    }

    public function test_beneficios_solo_si_el_administrador_los_escribio(): void
    {
        $this->tienda();
        $this->get('/')->assertOk()->assertDontSee('Comprar con nosotros');

        PortadaConfig::guardar('beneficios', [['icono' => 'bi-truck', 'titulo' => 'Envíos a todo el país', 'texto' => '']]);
        $this->get('/')->assertOk()->assertSee('Comprar con nosotros')->assertSee('Envíos a todo el país');
    }
}
