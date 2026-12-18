<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriasAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(PermisosSeeder::class);
        Ajuste::create([
            'nombre' => 'Tienda', 'descripcion' => 'd', 'sucursal' => 'M', 'direccion' => 'c', 'telefono' => '7',
            'logo' => 'l.jpg', 'imagen_login' => 'i.jpg', 'email' => 'a@b.com', 'divisa' => 'Bs', 'pagina_web' => 'w',
        ]);

        return User::factory()->create()->assignRole('SUPER ADMIN');
    }

    public function test_crud_de_categorias_funciona_de_punta_a_punta(): void
    {
        $this->actingAs($this->admin(), 'personal');

        $this->get('/admin/categorias')->assertOk()->assertSee('Listado de categorías');
        $this->get('/admin/categorias/create')->assertOk();

        $this->post('/admin/categorias/create', ['nombre' => 'Audífonos', 'slug' => 'audifonos', 'descripcion' => 'Protección'])
            ->assertRedirect();
        $categoria = Categoria::where('slug', 'audifonos')->firstOrFail();

        $this->get('/admin/categorias?buscar=Audífonos')->assertOk()->assertSee('Audífonos');
        $this->get('/admin/categoria/' . $categoria->id)->assertOk();
        $this->get('/admin/categoria/' . $categoria->id . '/edit')->assertOk()->assertSee('Audífonos');

        $this->put('/admin/categoria/' . $categoria->id, ['nombre' => 'Audífonos pro', 'slug' => 'audifonos'])->assertRedirect();
        $this->assertSame('Audífonos pro', $categoria->fresh()->nombre);

        $this->delete('/admin/categoria/' . $categoria->id)->assertRedirect();
        $this->assertSoftDeleted('categorias', ['id' => $categoria->id]);
    }
}
