<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;

/**
 * Búsqueda rápida de productos (JSON) para el pago manual del cliente (carrito) y la venta de mostrador.
 * Busca por nombre, código y categoría; muestra imagen, precio y existencias reales.
 */
class ProductoBuscadorController extends Controller
{
    /** Tienda: lo disponible primero; lo agotado y lo retirado se muestra marcado, sin botón de compra. */
    public function tienda(Request $request)
    {
        return response()->json($this->buscar($request, false));
    }

    /** Panel: mismo resultado más el precio como número, para completar la venta de mostrador. */
    public function admin(Request $request)
    {
        return response()->json($this->buscar($request, true));
    }

    private function buscar(Request $request, bool $paraPanel): array
    {
        $texto = trim((string) $request->query('q'));
        $categoriaId = (int) $request->query('categoria');
        $soloDisponibles = $request->boolean('disponibles');

        if (mb_strlen($texto) < 1 && ! $categoriaId) {
            return ['resultados' => [], 'mensaje' => 'Escribe el código o el nombre del producto.'];
        }

        // En la tienda también se buscan los productos retirados (borrado lógico) para mostrarlos como tales
        $consulta = ($paraPanel ? Producto::query() : Producto::withTrashed())
            ->with(['imagenes', 'categoria', 'promociones'])
            ->orderByRaw('CASE WHEN deleted_at IS NOT NULL THEN 2 WHEN stock <= 0 THEN 1 ELSE 0 END');

        // Un código exacto (o que empieza igual) sale primero: sirve para escanear o escribir el código
        if ($texto !== '') {
            $consulta->orderByRaw('CASE WHEN LOWER(codigo) = ? THEN 0 WHEN LOWER(codigo) LIKE ? THEN 1 ELSE 2 END', [mb_strtolower($texto), addcslashes(mb_strtolower($texto), '%_\\') . '%']);
        }

        $consulta->orderBy('nombre');

        if ($texto !== '') {
            // Cada palabra debe aparecer en el nombre, el código o la categoría
            foreach (array_filter(preg_split('/\s+/', $texto)) as $palabra) {
                $palabra = addcslashes($palabra, '%_\\');
                $consulta->where(function ($q) use ($palabra) {
                    $q->where('nombre', 'like', "%{$palabra}%")
                        ->orWhere('codigo', 'like', "%{$palabra}%")
                        ->orWhereHas('categoria', fn ($c) => $c->where('nombre', 'like', "%{$palabra}%"));
                });
            }
        }
        if ($categoriaId) {
            $consulta->where('categoria_id', $categoriaId);
        }
        if ($soloDisponibles || $paraPanel === false && $request->boolean('solo_stock')) {
            $consulta->where('stock', '>', 0)->whereNull('deleted_at');
        }

        $ajuste = Ajuste::first();

        $resultados = $consulta->limit(12)->get()->map(function (Producto $p) use ($ajuste, $paraPanel) {
            $imagen = $p->imagenes->first()?->imagen;
            $fila = [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'codigo' => $p->codigo,
                'categoria' => $p->categoria->nombre ?? null,
                'precio_texto' => $ajuste->divisa . ' ' . \App\Support\Dinero::formato($p->precioFinal()),
                'precio_lista_texto' => $p->enOferta() ? $ajuste->divisa . ' ' . \App\Support\Dinero::formato($p->precio_venta) : null,
                'oferta' => $p->enOferta() ? $p->precioInfo()['promocion']->etiqueta($ajuste->divisa) : null,
                'stock' => (int) $p->stock,
                'disponible' => $p->estaDisponible(),
                'estado' => $p->trashed() ? 'retirado' : ($p->stock > 0 ? 'disponible' : 'agotado'),
                'imagen' => $imagen ? asset('storage/' . $imagen) : null,
                'url' => url('/producto/' . $p->id),
            ];

            if ($paraPanel) {
                $fila['precio'] = $p->precioFinal();
            }

            return $fila;
        })->values();

        return ['resultados' => $resultados, 'mensaje' => $resultados->isEmpty() ? 'No encontramos productos con esa búsqueda.' : null];
    }

    /** Categorías para el filtro del buscador. */
    public static function categorias()
    {
        return Categoria::orderBy('nombre')->get(['id', 'nombre']);
    }
}
