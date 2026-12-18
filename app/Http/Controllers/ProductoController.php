<?php

namespace App\Http\Controllers;

use App\Support\ImagenOptimizada;
use App\Models\Producto;
use Illuminate\Http\Request;
use App\Models\Categoria;
use App\Models\Carrito;
use App\Models\DetalleOrden;
use App\Models\ProductoImagen;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Ajuste;
use App\Models\Alerta;
use App\Models\MovimientoInventario;
use App\Services\InventarioService;

class ProductoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $ajuste = Ajuste::first();
        $buscar = $request->get('buscar');
        // with() carga costos y fotos de una vez: el costo total y las miniaturas no hacen consultas extra
        $query = Producto::query()->with(['categoria', 'costos', 'imagenes']);

        if ($buscar) {
            // Los orWhere van agrupados para que no se mezclen con otros filtros
            $query->where(function ($q) use ($buscar) {
                $q->where('nombre', 'like', '%' . $buscar . '%')
                    ->orWhere('codigo', 'like', '%' . $buscar . '%')
                    ->orWhere('descripcion_corta', 'like', '%' . $buscar . '%')
                    ->orWhere('descripcion_larga', 'like', '%' . $buscar . '%');
            });
        }

        // withQueryString mantiene la búsqueda al cambiar de página
        $productos = $query->paginate(10)->withQueryString();
        return view('admin.productos.index', compact('productos', 'ajuste'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categorias = Categoria::all();
        $ajuste = Ajuste::first();
        return view('admin.productos.create', compact('categorias', 'ajuste'));
    }

    /**
     * Reglas de validación compartidas por store() y update().
     * El precio de venta ya NO se escribe a mano: se calcula con el costo y el % de ganancia.
     */
    private function reglas(?int $id = null): array
    {
        return [
            'nombre' => 'required|string|max:255',
            'codigo' => 'nullable|string|max:100|unique:productos,codigo' . ($id ? ',' . $id : ''),
            'descripcion_corta' => 'required|string|max:255',
            'descripcion_larga' => 'required|string',
            'precio_compra' => 'required|numeric|min:0|max:99999999.99',
            'porcentaje_ganancia' => 'nullable|numeric|min:0|max:99.99', // margen sobre la venta: debe ser menor que 100
            'stock' => 'required|integer|min:0',
            'categoria_id' => 'required|exists:categorias,id',
            'costos' => 'nullable|array',
            'costos.*.concepto' => 'nullable|string|max:100',
            'costos.*.monto' => 'nullable|numeric|min:0|max:99999999.99',
        ];
    }

    private function llenar(Producto $producto, Request $request): void
    {
        $producto->nombre = $request->nombre;
        // El código es opcional: vacío en un producto nuevo = se genera solo (P000123); vacío al editar = se conserva el actual
        if (filled($request->codigo)) {
            $producto->codigo = trim($request->codigo);
        } elseif (! $producto->exists) {
            $producto->codigo = 'TMP' . \Illuminate\Support\Str::random(12);
        }
        $producto->descripcion_corta = $request->descripcion_corta;
        $producto->descripcion_larga = \App\Support\HtmlSeguro::limpiar($request->descripcion_larga);
        $producto->precio_compra = $request->precio_compra;
        // Vacío = usa el % global de Ajustes
        $producto->porcentaje_ganancia = $request->filled('porcentaje_ganancia') ? $request->porcentaje_ganancia : null;
        // El stock solo cambia mediante movimientos de inventario (ver store y update)
        if (! $producto->exists) {
            $producto->stock = 0;
        }
        $producto->categoria_id = $request->categoria_id;
    }

    /** Reemplaza los costos adicionales del producto por los que llegan del formulario. */
    private function guardarCostos(Producto $producto, array $costos): void
    {
        $producto->costos()->delete();

        foreach ($costos as $costo) {
            $monto = $costo['monto'] ?? null;

            if ($monto === null || $monto === '') {
                continue; // fila vacía
            }

            $producto->costos()->create([
                'concepto' => trim($costo['concepto'] ?? '') ?: 'Costo adicional',
                'monto' => $monto,
            ]);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //return response()->json($request->all());
        $request->validate($this->reglas());

        DB::transaction(function () use ($request) {
            $producto = new Producto();
            $this->llenar($producto, $request);
            $producto->precio_venta = 0; // se calcula justo después de guardar los costos
            $producto->save();

            if (str_starts_with((string) $producto->codigo, 'TMP')) {
                $producto->codigo = 'P' . str_pad((string) $producto->id, 6, '0', STR_PAD_LEFT);
                $producto->save();
            }

            $this->guardarCostos($producto, $request->input('costos', []));
            $producto->recalcularPrecio();

            if ((int) $request->stock > 0) {
                app(InventarioService::class)->mover($producto->id, MovimientoInventario::INICIAL, (int) $request->stock, [
                    'motivo' => 'Stock inicial al crear el producto',
                ]);
            }
        });

        return redirect()->route('admin.productos.index')
            ->with('mensaje', 'Producto creado exitosamente')
            ->with('icono', 'success');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $producto = Producto::with('costos')->findOrFail($id);
        $ajuste = Ajuste::first();
        return view('admin.productos.show', compact('producto', 'ajuste'));
    }

    public function imagenes($id)
    {
        $producto = Producto::findOrFail($id);
        return view('admin.productos.imagenes', compact('producto'));
    }

    public function upload_imagen(Request $request, $id)
    {
        $request->validate([
            'imagenes' => 'required|array|min:1|max:20',
            'imagenes.*' => ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, false, true),
        ]);

        $producto = Producto::findOrFail($id);

        $subidas = 0;
        foreach (ImagenOptimizada::guardarVarias($request->file('imagenes', []), 'productos', 1600) as $ruta) {
            $producto->imagenes()->create(['imagen' => $ruta]);
            $subidas++;
        }

        return redirect()->route('admin.productos.imagenes', $producto->id)
            ->with('mensaje', $subidas === 1 ? 'Imagen subida exitosamente' : "$subidas imágenes subidas exitosamente")
            ->with('icono', 'success');
    }

    public function destroy_imagen(Request $request, $id)
    {
        $imagenProducto = ProductoImagen::findOrFail($id);
        $productoId = $imagenProducto->producto_id;
        if ($imagenProducto->imagen && Storage::disk('public')->exists($imagenProducto->imagen)) {
            Storage::disk('public')->delete($imagenProducto->imagen);
        }

        $imagenProducto->delete();

        return redirect()->route('admin.productos.imagenes', $productoId)
            ->with('mensaje', 'Imagen eliminada exitosamente')
            ->with('icono', 'success');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $producto = Producto::with('costos')->findOrFail($id);
        $categorias = Categoria::all();
        $ajuste = Ajuste::first();
        return view('admin.productos.edit', compact('producto', 'categorias', 'ajuste'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //return response()->json($request->all());
        $request->validate($this->reglas((int) $id));

        $producto = Producto::findOrFail($id);

        DB::transaction(function () use ($request, $producto) {
            $this->llenar($producto, $request);
            $producto->save();

            $this->guardarCostos($producto, $request->input('costos', []));
            $producto->recalcularPrecio();

            // Si cambió el stock en el formulario, queda registrado como ajuste
            app(InventarioService::class)->ajustarA($producto, (int) $request->stock, 'Ajuste desde la edición del producto');
        });

        return redirect()->route('admin.productos.index')
            ->with('mensaje', 'Producto actualizado exitosamente')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $producto = Producto::findOrFail($id);

        // Borrado lógico: el producto desaparece de la tienda y del panel, pero su historial
        // de ventas, compras e inventario se conserva intacto.
        DB::transaction(function () use ($producto) {
            Carrito::where('producto_id', $producto->id)->delete();
            $producto->favoritos()->delete();
            Alerta::activas()->where('producto_id', $producto->id)->update(['resuelta_at' => now()]);

            // Se libera el código para poder reutilizarlo
            $producto->codigo = $producto->codigo . '~eliminado' . $producto->id;
            $producto->save();
            $producto->delete();
        });

        return redirect()->route('admin.productos.index')
            ->with('mensaje', 'Producto eliminado. Su historial de ventas se conserva.')
            ->with('icono', 'success');
    }

    public function detalle_produto($id)
    {
        $ajuste = Ajuste::first();
        // También se puede ver un producto agotado o retirado (sin opción de compra)
        $producto = Producto::withTrashed()->with(['imagenes', 'categoria'])->findOrFail($id);
        $disponible = $producto->estaDisponible();
        $retirado = $producto->trashed();
        return view('web.detalle_producto', compact('ajuste', 'producto', 'disponible', 'retirado'));
    }

}
