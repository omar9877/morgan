<?php

namespace App\Http\Controllers;

use App\Support\ImagenOptimizada;
use App\Models\EmpresaEncomienda;
use App\Models\PuntoEntrega;
use App\Models\PuntoEntregaImagen;
use App\Models\TarifaDomicilio;
use App\Models\TarifaEncomienda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Panel de envíos: puntos de entrega en mano (con fotos y Google Maps), entregas a domicilio
 * con costo adicional y empresas de encomienda (flota / aérea) con sus tarifas por departamento.
 */
class EnvioAdminController extends Controller
{
    private const TABS = ['puntos', 'domicilio', 'empresas'];

    /* ------------------------------------------------------------------ Pantalla principal */

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'puntos';

        $puntos = PuntoEntrega::with('imagenes')
            ->orderBy('ciudad')->orderBy('zona')->orderBy('orden')->orderBy('nombre')
            ->get();

        $domicilio = TarifaDomicilio::orderBy('ciudad')->orderBy('orden')->orderBy('zona')->get();

        $empresas = EmpresaEncomienda::withCount('tarifas')->orderBy('tipo')->orderBy('nombre')->get();

        // Zonas ya usadas: se sugieren al escribir una nueva para que queden bien clasificadas
        $zonas = $puntos->pluck('zona')->merge($domicilio->pluck('zona'))->unique()->sort()->values();

        return view('admin.envios.index', [
            'tab' => $tab,
            'puntos' => $puntos,
            'domicilio' => $domicilio,
            'empresas' => $empresas,
            'zonas' => $zonas,
            'ciudades' => PuntoEntrega::CIUDADES,
            'departamentos' => array_keys(config('envios.departamentos')),
        ]);
    }

    /* ------------------------------------------------------------------ Puntos de entrega en mano */

    private function reglasPunto(): array
    {
        return [
            'ciudad' => 'required|in:' . implode(',', PuntoEntrega::CIUDADES),
            'zona' => 'required|string|max:80',
            'nombre' => 'required|string|max:120',
            'direccion' => 'required|string|max:255',
            'referencia' => 'nullable|string|max:1000',
            'horario' => 'nullable|string|max:120',
            'maps_url' => ['nullable', 'url', 'max:500', $this->reglaGoogleMaps()],
            'orden' => 'nullable|integer|min:0|max:9999',
            'fotos' => 'nullable|array|max:8',
            'fotos.*' => ImagenOptimizada::reglas(),
        ];
    }

    /** El enlace debe ser de Google Maps (no se aceptan páginas cualquiera). */
    private function reglaGoogleMaps(): \Closure
    {
        return function ($atributo, $valor, $falla) {
            if ($valor === null || $valor === '') {
                return;
            }
            $host = strtolower((string) parse_url($valor, PHP_URL_HOST));
            $ruta = (string) parse_url($valor, PHP_URL_PATH);
            $esMaps = $host === 'maps.app.goo.gl'
                || $host === 'goo.gl'
                || str_starts_with($host, 'maps.google.')
                || ((str_starts_with($host, 'www.google.') || str_starts_with($host, 'google.')) && str_starts_with($ruta, '/maps'));

            if (! $esMaps) {
                $falla('El enlace debe ser de Google Maps (por ejemplo https://maps.app.goo.gl/... o https://www.google.com/maps/...).');
            }
        };
    }

    private function datosPunto(Request $request): array
    {
        $datos = $request->only(['ciudad', 'zona', 'nombre', 'direccion', 'referencia', 'horario', 'maps_url']);
        $datos['zona'] = trim($datos['zona']);
        $datos['orden'] = (int) $request->input('orden', 0);
        $datos['activo'] = $request->boolean('activo');
        $datos['acepta_tarjeta'] = $request->boolean('acepta_tarjeta');

        return $datos;
    }

    private function guardarFotos(Request $request, PuntoEntrega $punto): void
    {
        foreach (ImagenOptimizada::guardarVarias($request->file('fotos', []), 'puntos-entrega', 1600) as $ruta) {
            $punto->imagenes()->create(['imagen' => $ruta]);
        }
    }

    public function puntoStore(Request $request)
    {
        $request->validate($this->reglasPunto());

        DB::transaction(function () use ($request) {
            $punto = PuntoEntrega::create($this->datosPunto($request));
            $this->guardarFotos($request, $punto);
        });

        return $this->volver('puntos', 'Punto de entrega agregado.');
    }

    public function puntoEdit($id)
    {
        return view('admin.envios.punto_edit', [
            'punto' => PuntoEntrega::with('imagenes')->findOrFail($id),
            'ciudades' => PuntoEntrega::CIUDADES,
            'zonas' => PuntoEntrega::query()->select('zona')->distinct()->orderBy('zona')->pluck('zona'),
        ]);
    }

    public function puntoUpdate(Request $request, $id)
    {
        $request->validate($this->reglasPunto());
        $punto = PuntoEntrega::findOrFail($id);

        DB::transaction(function () use ($request, $punto) {
            $punto->update($this->datosPunto($request));
            $this->guardarFotos($request, $punto);
        });

        return $this->volver('puntos', 'Punto de entrega actualizado.');
    }

    public function puntoDestroy($id)
    {
        PuntoEntrega::with('imagenes')->findOrFail($id)->eliminarConFotos();

        return $this->volver('puntos', 'Punto de entrega eliminado.');
    }

    public function puntoImagenDestroy($id)
    {
        $imagen = PuntoEntregaImagen::findOrFail($id);
        Storage::disk('public')->delete($imagen->imagen);
        $puntoId = $imagen->punto_entrega_id;
        $imagen->delete();

        return redirect()->route('admin.envios.puntos.edit', $puntoId)
            ->with('mensaje', 'Foto eliminada.')->with('icono', 'success');
    }

    /* ------------------------------------------------------------------ Entregas a domicilio */

    private function reglasDomicilio(): array
    {
        return [
            'ciudad' => 'required|in:' . implode(',', PuntoEntrega::CIUDADES),
            'zona' => 'required|string|max:80',
            'costo' => 'required|numeric|min:0|max:99999999.99',
            'tiempo' => 'nullable|string|max:80',
            'descripcion' => 'nullable|string|max:255',
            'orden' => 'nullable|integer|min:0|max:9999',
        ];
    }

    private function datosDomicilio(Request $request): array
    {
        $datos = $request->only(['ciudad', 'zona', 'costo', 'tiempo', 'descripcion']);
        $datos['zona'] = trim($datos['zona']);
        $datos['orden'] = (int) $request->input('orden', 0);
        $datos['activo'] = $request->boolean('activo');
        $datos['acepta_tarjeta'] = $request->boolean('acepta_tarjeta');

        return $datos;
    }

    public function domicilioStore(Request $request)
    {
        $request->validate($this->reglasDomicilio());
        TarifaDomicilio::create($this->datosDomicilio($request));

        return $this->volver('domicilio', 'Tarifa de entrega a domicilio agregada.');
    }

    public function domicilioEdit($id)
    {
        return view('admin.envios.domicilio_edit', [
            'tarifa' => TarifaDomicilio::findOrFail($id),
            'ciudades' => PuntoEntrega::CIUDADES,
        ]);
    }

    public function domicilioUpdate(Request $request, $id)
    {
        $request->validate($this->reglasDomicilio());
        TarifaDomicilio::findOrFail($id)->update($this->datosDomicilio($request));

        return $this->volver('domicilio', 'Tarifa actualizada.');
    }

    public function domicilioDestroy($id)
    {
        TarifaDomicilio::findOrFail($id)->delete();

        return $this->volver('domicilio', 'Tarifa eliminada.');
    }

    /* ------------------------------------------------------------------ Empresas de encomienda */

    private function reglasEmpresa(): array
    {
        return [
            'nombre' => 'required|string|max:120',
            'tipo' => 'required|in:' . implode(',', array_keys(EmpresaEncomienda::TIPOS)),
            'telefono' => 'nullable|string|max:60',
            'direccion_origen' => 'nullable|string|max:255',
            'maps_url' => ['nullable', 'url', 'max:500', $this->reglaGoogleMaps()],
            'notas' => 'nullable|string|max:1000',
        ];
    }

    public function empresaStore(Request $request)
    {
        $request->validate($this->reglasEmpresa());

        $datos = $request->only(['nombre', 'tipo', 'telefono', 'direccion_origen', 'maps_url', 'notas']);
        $datos['activo'] = $request->boolean('activo', true);
        $empresa = EmpresaEncomienda::create($datos);

        return redirect()->route('admin.envios.empresas.edit', $empresa->id)
            ->with('mensaje', 'Empresa agregada. Ahora agrega sus precios por departamento.')->with('icono', 'success');
    }

    public function empresaEdit($id)
    {
        return view('admin.envios.empresa_edit', [
            'empresa' => EmpresaEncomienda::with(['tarifas' => fn ($q) => $q->orderBy('departamento')->orderBy('precio')])->findOrFail($id),
            'departamentos' => array_keys(config('envios.departamentos')),
        ]);
    }

    public function empresaUpdate(Request $request, $id)
    {
        $request->validate($this->reglasEmpresa());

        $datos = $request->only(['nombre', 'tipo', 'telefono', 'direccion_origen', 'maps_url', 'notas']);
        $datos['activo'] = $request->boolean('activo');
        EmpresaEncomienda::findOrFail($id)->update($datos);

        return redirect()->route('admin.envios.empresas.edit', $id)
            ->with('mensaje', 'Empresa actualizada.')->with('icono', 'success');
    }

    public function empresaDestroy($id)
    {
        // Sus tarifas se borran en cascada (llave foránea)
        EmpresaEncomienda::findOrFail($id)->delete();

        return $this->volver('empresas', 'Empresa eliminada con todas sus tarifas.');
    }

    /* ------------------------------------------------------------------ Tarifas de encomienda */

    private function reglasTarifa(): array
    {
        return [
            'departamento' => 'required|in:' . implode(',', array_keys(config('envios.departamentos'))),
            'ciudad_destino' => 'nullable|string|max:80',
            'precio' => 'required|numeric|min:0|max:99999999.99',
            'detalle' => 'nullable|string|max:120',
            'tiempo' => 'nullable|string|max:80',
        ];
    }

    public function tarifaStore(Request $request, $empresaId)
    {
        $empresa = EmpresaEncomienda::findOrFail($empresaId);
        $request->validate($this->reglasTarifa());

        $datos = $request->only(['departamento', 'ciudad_destino', 'precio', 'detalle', 'tiempo']);
        $datos['activo'] = true;
        $empresa->tarifas()->create($datos);

        return redirect()->route('admin.envios.empresas.edit', $empresa->id)
            ->with('mensaje', 'Tarifa agregada.')->with('icono', 'success');
    }

    public function tarifaUpdate(Request $request, $id)
    {
        $tarifa = TarifaEncomienda::findOrFail($id);
        $request->validate($this->reglasTarifa());

        $datos = $request->only(['departamento', 'ciudad_destino', 'precio', 'detalle', 'tiempo']);
        $datos['activo'] = $request->boolean('activo');
        $tarifa->update($datos);

        return redirect()->route('admin.envios.empresas.edit', $tarifa->empresa_id)
            ->with('mensaje', 'Tarifa actualizada.')->with('icono', 'success');
    }

    public function tarifaDestroy($id)
    {
        $tarifa = TarifaEncomienda::findOrFail($id);
        $empresaId = $tarifa->empresa_id;
        $tarifa->delete();

        return redirect()->route('admin.envios.empresas.edit', $empresaId)
            ->with('mensaje', 'Tarifa eliminada.')->with('icono', 'success');
    }

    private function volver(string $tab, string $mensaje)
    {
        return redirect()->route('admin.envios.index', ['tab' => $tab])
            ->with('mensaje', $mensaje)->with('icono', 'success');
    }
}
