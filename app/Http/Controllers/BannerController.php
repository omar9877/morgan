<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Categoria;
use App\Models\Producto;
use App\Support\ImagenOptimizada;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Administración de los banners del carrusel de la portada. */
class BannerController extends Controller
{
    public function index()
    {
        $banners = Banner::orderBy('orden')->orderBy('id')->get();

        return view('admin.banners.index', compact('banners'));
    }

    public function create()
    {
        return view('admin.banners.create', $this->datosFormulario(new Banner(['activo' => true, 'duracion_segundos' => 6, 'enlace_tipo' => 'ninguno'])));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request, true);

        $banner = new Banner($datos);
        $banner->orden = (int) Banner::max('orden') + 1;
        $banner->imagen_escritorio = ImagenOptimizada::guardar($request->file('imagen_escritorio'), 'banners', 1920);
        if ($request->hasFile('imagen_movil')) {
            $banner->imagen_movil = ImagenOptimizada::guardar($request->file('imagen_movil'), 'banners', 1080);
        }
        $banner->save();

        return redirect()->route('admin.banners.index')->with('mensaje', 'Banner creado')->with('icono', 'success');
    }

    public function edit($id)
    {
        return view('admin.banners.edit', $this->datosFormulario(Banner::findOrFail($id)));
    }

    public function update(Request $request, $id)
    {
        $banner = Banner::findOrFail($id);
        $banner->fill($this->validar($request, false));

        // Se reemplaza solo lo que se sube; al cambiar una imagen se borra únicamente su archivo anterior.
        if ($request->hasFile('imagen_escritorio')) {
            $anterior = $banner->imagen_escritorio;
            $banner->imagen_escritorio = ImagenOptimizada::guardar($request->file('imagen_escritorio'), 'banners', 1920);
            ImagenOptimizada::borrar($anterior);
        }
        if ($request->hasFile('imagen_movil')) {
            $anterior = $banner->imagen_movil;
            $banner->imagen_movil = ImagenOptimizada::guardar($request->file('imagen_movil'), 'banners', 1080);
            ImagenOptimizada::borrar($anterior);
        } elseif ($request->boolean('quitar_imagen_movil') && $banner->imagen_movil) {
            ImagenOptimizada::borrar($banner->imagen_movil);
            $banner->imagen_movil = null;
        }
        $banner->save();

        return redirect()->route('admin.banners.index')->with('mensaje', 'Banner actualizado')->with('icono', 'success');
    }

    public function alternar($id)
    {
        $banner = Banner::findOrFail($id);
        $banner->update(['activo' => ! $banner->activo]);

        return back()->with('mensaje', $banner->activo ? 'Banner activado' : 'Banner desactivado')->with('icono', 'success');
    }

    public function destroy($id)
    {
        $banner = Banner::findOrFail($id);
        ImagenOptimizada::borrar($banner->imagen_escritorio);
        ImagenOptimizada::borrar($banner->imagen_movil);
        $banner->delete();

        return redirect()->route('admin.banners.index')->with('mensaje', 'Banner eliminado')->with('icono', 'success');
    }

    /** Guarda el orden elegido arrastrando o con las flechas: orden[] = ids en el orden nuevo. */
    public function ordenar(Request $request)
    {
        $ids = array_values(array_filter((array) $request->input('orden'), 'is_numeric'));
        foreach ($ids as $posicion => $id) {
            Banner::whereKey($id)->update(['orden' => $posicion + 1]);
        }

        return back()->with('mensaje', 'Orden de banners guardado')->with('icono', 'success');
    }

    private function datosFormulario(Banner $banner): array
    {
        return [
            'banner' => $banner,
            'productos' => Producto::orderBy('nombre')->get(['id', 'nombre', 'codigo']),
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre']),
        ];
    }

    private function validar(Request $request, bool $creando): array
    {
        $tipo = $request->input('enlace_tipo', 'ninguno');

        $reglas = [
            'titulo' => 'nullable|string|max:255',
            'descripcion' => 'nullable|string|max:500',
            'texto_boton' => 'nullable|string|max:60',
            'enlace_tipo' => ['required', Rule::in(array_keys(Banner::TIPOS_ENLACE))],
            'enlace_valor' => match ($tipo) {
                'producto' => ['required', Rule::exists('productos', 'id')],
                'categoria' => ['required', Rule::exists('categorias', 'id')],
                'url' => ['required', 'url:http,https', 'max:500'],
                default => ['nullable'],
            },
            'imagen_escritorio' => ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, false, $creando),
            'imagen_movil' => ImagenOptimizada::reglas(),
            'duracion_segundos' => 'required|integer|min:2|max:60',
            'publicar_desde' => 'nullable|date',
            'publicar_hasta' => 'nullable|date|after_or_equal:publicar_desde',
        ];

        $datos = $request->validate($reglas, [
            'imagen_escritorio.required' => 'Sube la imagen del banner para computadora.',
            'enlace_valor.required' => 'Elige o escribe el destino del enlace.',
        ]);

        $datos['activo'] = $request->boolean('activo');
        if (! in_array($tipo, ['producto', 'categoria', 'url'], true)) {
            $datos['enlace_valor'] = null;
        }
        unset($datos['imagen_escritorio'], $datos['imagen_movil']);

        return $datos;
    }
}
