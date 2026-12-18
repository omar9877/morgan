<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\SimCorrida;
use App\Services\SimulacionService;
use App\Support\Simulacion\MotorSimulacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Simulación del negocio con datos ficticios.
 * Todo lo que se genera aquí vive en tablas sim_*, separado de las ventas, el inventario y las finanzas reales.
 */
class SimulacionController extends Controller
{
    private const DEFECTOS = [
        'politica' => 'rop_temprana', 'dias' => 150, 'replicas' => 200, 'semilla' => 2026, 'max_productos' => 12,
        'stock_inicial' => 'real', 'vivos_semana' => 3, 'escala_demanda' => 1, 'escala_reposicion' => 1,
        'dias_seg' => 3, 'cobertura' => 14,
        'pedidos_pico' => 20, 'servicio_manual' => 5, 'servicio_sistema' => 2.5, 'replicas_cola' => 1000,
        'inv_min' => 1400, 'inv_moda' => 1560, 'inv_max' => 1900, 'ben_min' => 100, 'ben_moda' => 250, 'ben_max' => 400,
    ];

    public function __construct(private SimulacionService $servicio)
    {
    }

    public function index()
    {
        $corridas = SimCorrida::with('usuario')->latest()->get();
        $productos = $this->servicio->productosBase(SimulacionService::MAX_PRODUCTOS, 'real');

        return view('admin.simulacion.index', [
            'ajuste' => Ajuste::first(),
            'corridas' => $corridas,
            'defectos' => self::DEFECTOS,
            'politicas' => MotorSimulacion::POLITICAS,
            'productosDisponibles' => count($productos),
            'productosConVentas' => count(array_filter($productos, fn ($p) => $p['demanda_origen'] === 'real')),
            'maxCorridas' => SimulacionService::MAX_CORRIDAS,
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'nullable|string|max:120',
            'politica' => 'nullable|in:' . implode(',', array_keys(MotorSimulacion::POLITICAS)),
            'dias' => 'nullable|integer|min:30|max:365',
            'replicas' => 'nullable|integer|min:20|max:' . SimulacionService::MAX_REPLICAS,
            'semilla' => 'nullable|integer|min:1|max:999999',
            'max_productos' => 'nullable|integer|min:1|max:' . SimulacionService::MAX_PRODUCTOS,
            'stock_inicial' => 'nullable|in:real,cobertura',
            'vivos_semana' => 'nullable|numeric|min:0.5|max:7',
            'escala_demanda' => 'nullable|numeric|min:0.2|max:5',
            'escala_reposicion' => 'nullable|numeric|min:0.5|max:3',
            'dias_seg' => 'nullable|integer|min:0|max:14',
            'cobertura' => 'nullable|integer|min:3|max:60',
            'pedidos_pico' => 'nullable|numeric|min:2|max:100',
            'servicio_manual' => 'nullable|numeric|min:0.5|max:30',
            'servicio_sistema' => 'nullable|numeric|min:0.5|max:30',
            'replicas_cola' => 'nullable|integer|min:100|max:3000',
            'inv_min' => 'nullable|numeric|gt:0', 'inv_moda' => 'nullable|numeric|gt:0', 'inv_max' => 'nullable|numeric|gt:0',
            'ben_min' => 'nullable|numeric|gt:0', 'ben_moda' => 'nullable|numeric|gt:0', 'ben_max' => 'nullable|numeric|gt:0',
        ]);

        $d = array_merge(self::DEFECTOS, array_filter($datos, fn ($v) => $v !== null && $v !== ''));

        foreach (['inv' => 'la inversión', 'ben' => 'el beneficio mensual'] as $pref => $texto) {
            if (! ($d["{$pref}_min"] <= $d["{$pref}_moda"] && $d["{$pref}_moda"] <= $d["{$pref}_max"])) {
                throw ValidationException::withMessages(["{$pref}_moda" => "Para {$texto} debe cumplirse: mínimo ≤ más probable ≤ máximo."]);
            }
        }

        $d['nombre'] = $datos['nombre'] ?? null;
        $d['parametros'] = [
            'p_vivo' => $d['vivos_semana'] / 7,
            'escala_demanda' => (float) $d['escala_demanda'],
            'escala_reposicion' => (float) $d['escala_reposicion'],
            'dias_seg' => (int) $d['dias_seg'],
            'cobertura' => (int) $d['cobertura'],
        ];

        try {
            $corrida = $this->servicio->ejecutar($d, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['simulacion' => $e->getMessage()]);
        }

        return redirect()->route('admin.simulacion.show', $corrida->id)
            ->with('mensaje', 'Simulación lista (datos ficticios)')->with('icono', 'success');
    }

    public function show(Request $request, $id)
    {
        $corrida = SimCorrida::with('usuario')->findOrFail($id);

        $ventas = DB::table('sim_ventas')->where('corrida_id', $corrida->id)
            ->when($request->filled('producto'), fn ($q) => $q->where('producto_id', (int) $request->producto))
            ->when(! $request->boolean('todos'), fn ($q) => $q->where(fn ($w) => $w->where('demanda', '>', 0)->orWhere('qr_vencidas', '>', 0)))
            ->orderBy('dia')->orderBy('producto')
            ->paginate(25, ['*'], 'ventas_page')->withQueryString();

        $compras = DB::table('sim_compras')->where('corrida_id', $corrida->id)
            ->orderBy('dia_pedido')->orderBy('producto')
            ->paginate(25, ['*'], 'compras_page')->withQueryString();

        $diasVivo = DB::table('sim_dias')->where('corrida_id', $corrida->id)->where('vivo', 1)->pluck('dia')->flip()->all();

        return view('admin.simulacion.show', [
            'diasVivo' => $diasVivo,
            'ajuste' => Ajuste::first(),
            'corrida' => $corrida,
            'ventas' => $ventas,
            'compras' => $compras,
            'politicas' => MotorSimulacion::POLITICAS,
            'tab' => $request->get('tab', 'ventas'),
        ]);
    }

    /** Datos JSON para los gráficos: serie diaria de la simulación y, opcionalmente, el stock de un producto. */
    public function datos(Request $request, $id)
    {
        $corrida = SimCorrida::findOrFail($id);

        $dias = DB::table('sim_dias')->where('corrida_id', $corrida->id)->orderBy('dia')
            ->get(['dia', 'fecha', 'vivo', 'demanda', 'vendidas', 'perdidas', 'ingreso', 'costo', 'valor_inventario']);

        $stock = [];
        if ($request->filled('producto')) {
            $stock = DB::table('sim_ventas')->where('corrida_id', $corrida->id)->where('producto_id', (int) $request->producto)
                ->orderBy('dia')->get(['dia', 'stock_final', 'vendidas', 'perdidas']);
        }

        return response()->json(['dias' => $dias, 'stock' => $stock]);
    }

    public function destroy($id)
    {
        $this->servicio->eliminar(SimCorrida::findOrFail($id));

        return redirect()->route('admin.simulacion.index')->with('mensaje', 'Simulación eliminada')->with('icono', 'success');
    }

    /** Deshace TODA la simulación. Pide escribir DESHACER para evitar clics por error. */
    public function deshacer(Request $request)
    {
        $request->validate(['confirmar' => 'required|in:DESHACER'], [
            'confirmar.required' => 'Escribe DESHACER para confirmar.',
            'confirmar.in' => 'Escribe DESHACER (en mayúsculas) para confirmar.',
        ]);

        $n = $this->servicio->deshacerTodo();

        return redirect()->route('admin.simulacion.index')
            ->with('mensaje', $n > 0 ? "Simulación deshecha: se eliminaron {$n} corrida(s) y todos sus datos ficticios. Tus ventas reales no se tocaron." : 'No había nada que deshacer.')
            ->with('icono', 'success');
    }
}
