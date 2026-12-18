<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\PortadaConfig;
use App\Models\PortadaFoto;
use App\Services\PortadaService;
use App\Support\ImagenOptimizada;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Módulo "Personalización de página principal": centraliza lo visual de la portada. */
class PortadaAdminController extends Controller
{
    public function index(PortadaService $portada)
    {
        return view('admin.portada.index', [
            'secciones' => $portada->secciones(),
            'nombresSecciones' => PortadaService::SECCIONES,
            'beneficios' => array_pad(PortadaConfig::obtener('beneficios', []), 6, []),
            'iconos' => PortadaService::ICONOS_BENEFICIO,
            'acerca' => PortadaConfig::obtener('acerca', []),
            'redes' => PortadaConfig::obtener('redes', []),
            'redesLista' => PortadaService::REDES,
            'fotosAcerca' => PortadaFoto::de('acerca')->get(),
            'fotosRedes' => PortadaFoto::de('redes')->get(),
            'totalBanners' => Banner::count(),
            'bannersVigentes' => Banner::vigentes()->count(),
        ]);
    }

    /** Guarda un bloque de la personalización: secciones | beneficios | acerca | redes. */
    public function guardar(Request $request, string $bloque)
    {
        match ($bloque) {
            'secciones' => $this->guardarSecciones($request),
            'beneficios' => $this->guardarBeneficios($request),
            'acerca' => $this->guardarAcerca($request),
            'redes' => $this->guardarRedes($request),
            default => abort(404),
        };

        return redirect()->to(route('admin.portada.index') . '#' . $bloque)
            ->with('mensaje', 'Cambios guardados')->with('icono', 'success');
    }

    private function guardarSecciones(Request $request): void
    {
        $orden = array_values(array_unique(array_filter((array) $request->input('orden'), fn ($c) => isset(PortadaService::SECCIONES[$c]))));
        $visibles = (array) $request->input('visible', []);

        // Las que no llegaron en la lista se agregan al final para no perder ninguna.
        foreach (array_keys(PortadaService::SECCIONES) as $clave) {
            if (! in_array($clave, $orden, true)) {
                $orden[] = $clave;
            }
        }

        PortadaConfig::guardar('secciones', array_map(
            fn ($clave) => ['clave' => $clave, 'visible' => in_array($clave, $visibles, true)],
            $orden
        ));
    }

    private function guardarBeneficios(Request $request): void
    {
        $request->validate([
            'beneficios' => 'array|max:6',
            'beneficios.*.titulo' => 'nullable|string|max:60',
            'beneficios.*.texto' => 'nullable|string|max:160',
            'beneficios.*.icono' => ['nullable', Rule::in(array_keys(PortadaService::ICONOS_BENEFICIO))],
        ]);

        $lista = [];
        foreach ((array) $request->input('beneficios') as $b) {
            $titulo = trim((string) ($b['titulo'] ?? ''));
            if ($titulo !== '') {
                $lista[] = ['icono' => $b['icono'] ?? 'bi-star', 'titulo' => $titulo, 'texto' => trim((string) ($b['texto'] ?? ''))];
            }
        }
        PortadaConfig::guardar('beneficios', $lista);
    }

    private function guardarAcerca(Request $request): void
    {
        $datos = $request->validate([
            'quienes_somos' => 'nullable|string|max:2000',
            'historia' => 'nullable|string|max:3000',
            'mision' => 'nullable|string|max:1000',
            'vision' => 'nullable|string|max:1000',
            'valores' => 'nullable|string|max:1000',
        ]);
        PortadaConfig::guardar('acerca', array_map(fn ($v) => trim((string) $v), $datos));
    }

    private function guardarRedes(Request $request): void
    {
        $reglas = [];
        foreach (array_keys(PortadaService::REDES) as $clave) {
            $reglas[$clave] = 'nullable|url:http,https|max:500';
        }
        $datos = $request->validate($reglas);
        PortadaConfig::guardar('redes', array_map(fn ($v) => trim((string) $v), $datos));
    }

    /** Sube una o varias fotos de "acerca" o "redes". */
    public function subirFotos(Request $request)
    {
        $request->validate([
            'tipo' => ['required', Rule::in(['acerca', 'redes'])],
            'imagenes' => 'required|array|max:10',
            'imagenes.*' => ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, false, true),
            'enlace' => 'nullable|url:http,https|max:500',
            'descripcion' => 'nullable|string|max:255',
        ], ['imagenes.required' => 'Elige al menos una fotografía.']);

        $tipo = $request->input('tipo');
        $orden = (int) PortadaFoto::where('tipo', $tipo)->max('orden');
        foreach ($request->file('imagenes') as $archivo) {
            PortadaFoto::create([
                'tipo' => $tipo,
                'imagen' => ImagenOptimizada::guardar($archivo, 'portada', 1400),
                'descripcion' => $request->input('descripcion'),
                'enlace' => $tipo === 'redes' ? $request->input('enlace') : null,
                'orden' => ++$orden,
            ]);
        }

        return redirect()->to(route('admin.portada.index') . '#' . $tipo)
            ->with('mensaje', 'Fotografías agregadas')->with('icono', 'success');
    }

    /** Reemplaza el archivo de una foto sin cambiar su lugar. */
    public function reemplazarFoto(Request $request, $id)
    {
        $foto = PortadaFoto::findOrFail($id);
        $request->validate(['imagen' => ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, false, true)]);

        $anterior = $foto->imagen;
        $foto->update(['imagen' => ImagenOptimizada::guardar($request->file('imagen'), 'portada', 1400)]);
        ImagenOptimizada::borrar($anterior);

        return redirect()->to(route('admin.portada.index') . '#' . $foto->tipo)
            ->with('mensaje', 'Fotografía reemplazada')->with('icono', 'success');
    }

    public function borrarFoto($id)
    {
        $foto = PortadaFoto::findOrFail($id);
        ImagenOptimizada::borrar($foto->imagen);
        $foto->delete();

        return redirect()->to(route('admin.portada.index') . '#' . $foto->tipo)
            ->with('mensaje', 'Fotografía eliminada')->with('icono', 'success');
    }

    public function ordenarFotos(Request $request, string $tipo)
    {
        abort_unless(in_array($tipo, ['acerca', 'redes'], true), 404);
        $ids = array_values(array_filter((array) $request->input('orden'), 'is_numeric'));
        foreach ($ids as $posicion => $id) {
            PortadaFoto::where('tipo', $tipo)->whereKey($id)->update(['orden' => $posicion + 1]);
        }

        return redirect()->to(route('admin.portada.index') . '#' . $tipo)
            ->with('mensaje', 'Orden guardado')->with('icono', 'success');
    }
}
