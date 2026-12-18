<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use App\Support\ImagenOptimizada;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
   public function index(Request $request)
    {
        $buscar = trim((string) $request->get('buscar'));
        $query = Categoria::query()->withCount('productos')->orderBy('nombre');

        if ($buscar !== '') {
            // Agrupado: así la búsqueda no se mezcla con el borrado lógico
            $query->where(function ($q) use ($buscar) {
                $q->where('nombre', 'like', '%' . $buscar . '%')
                    ->orWhere('descripcion', 'like', '%' . $buscar . '%');
            });
        }

        $categorias = $query->paginate(10)->withQueryString();
        return view('admin.categorias.index', compact('categorias'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.categorias.create');
    }

    /**
     * Store a newly created resource in storage.
     */
   public function store(Request $request)
    {
        //return response()->json($request->all());
        $request->validate([
            'nombre' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categorias,slug',
            'descripcion' => 'nullable|string',
            'imagen' => ImagenOptimizada::reglas(),
        ]);
        $categoria = new Categoria();
        $categoria->nombre = $request->nombre;
        $categoria->slug = $request->slug;
        $categoria->descripcion = $request->descripcion;
        if ($request->hasFile('imagen')) {
            $categoria->imagen = ImagenOptimizada::guardar($request->file('imagen'), 'categorias', 1000);
        }
        $categoria->save();

        return redirect()->route('admin.categorias.index')
            ->with('mensaje', 'Categoría creada exitosamente')
            ->with('icono', 'success');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $categoria = Categoria::findOrFail($id);
        return view('admin.categorias.show', compact('categoria'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $categoria = Categoria::findOrFail($id);
        // Solo productos de esta categoría que tengan foto: sirven para el círculo de la tarjeta grande
        $productos = Producto::where('categoria_id', $categoria->id)
            ->whereHas('imagenes')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo']);
        return view('admin.categorias.edit', compact('categoria', 'productos'));
    }

    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, $id)
    {
        //return response()->json($request->all());
        $request->validate([
            'nombre' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categorias,slug,'.$id,
            'descripcion' => 'nullable|string',
            'imagen' => ImagenOptimizada::reglas(),
            // El producto del círculo debe ser de esta misma categoría
            'producto_destacado_id' => [
                'nullable',
                'integer',
                \Illuminate\Validation\Rule::exists('productos', 'id')->where('categoria_id', $id),
            ],
        ]);
        $categoria = Categoria::findOrFail($id);
        $categoria->nombre = $request->nombre;
        $categoria->slug = $request->slug;
        $categoria->descripcion = $request->descripcion;
        $categoria->producto_destacado_id = $request->input('producto_destacado_id') ?: null;

        // Foto personalizada: se reemplaza al subir una nueva o se elimina con la casilla "Quitar foto".
        // Solo se borra el archivo anterior de esta categoría (las fotos de productos no se tocan).
        if ($request->hasFile('imagen')) {
            $anterior = $categoria->imagen;
            $categoria->imagen = ImagenOptimizada::guardar($request->file('imagen'), 'categorias', 1000);
            ImagenOptimizada::borrar($anterior);
        } elseif ($request->boolean('quitar_imagen') && $categoria->imagen) {
            ImagenOptimizada::borrar($categoria->imagen);
            $categoria->imagen = null;
        }
        $categoria->save();

        return redirect()->route('admin.categorias.index')
            ->with('mensaje', 'Categoría actualizada exitosamente')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
   public function destroy($id)
    {
        $categoria = Categoria::findOrFail($id);

        // Antes, borrar una categoría borraba en cascada sus productos y hasta su historial de ventas
        $productos = $categoria->productos()->count();
        if ($productos > 0) {
            return redirect()->route('admin.categorias.index')
                ->with('mensaje', "No se puede eliminar: tiene {$productos} producto(s). Muévelos a otra categoría o elimínalos primero.")
                ->with('icono', 'error');
        }

        // Borrado lógico: se libera el slug para poder reutilizarlo
        $categoria->slug = $categoria->slug . '-eliminada-' . $categoria->id;
        $categoria->save();
        $categoria->delete();

        return redirect()->route('admin.categorias.index')
            ->with('mensaje', 'Categoría eliminada exitosamente')
            ->with('icono', 'success');
    }
}
