<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\GastoPeriodo;
use App\Models\MovimientoFinanciero;
use App\Models\Periodo;
use App\Services\RepartoGastos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Gastos por período: los gastos de viaje y fijos se reparten entre los productos comprados
 * en el período, en proporción a su valor de compra (ver App\Services\RepartoGastos).
 * Las compras se registran en Compras; aquí solo se ven y se cargan los gastos.
 */
class PeriodoController extends Controller
{
    public function __construct(private RepartoGastos $reparto)
    {
    }

    public function index()
    {
        $ajuste = Ajuste::first();
        $periodos = Periodo::withCount('compras')
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->paginate(10);

        return view('admin.periodos.index', compact('periodos', 'ajuste'));
    }

    public function create()
    {
        $inicio = now()->toDateString();
        $fin = now()->addDays(RepartoGastos::DIAS_PERIODO - 1)->toDateString();

        return view('admin.periodos.create', compact('inicio', 'fin'));
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        try {
            $periodo = $this->reparto->crearPeriodo(trim($datos['nombre']), $datos['fecha_inicio'], $datos['fecha_fin']);
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['fecha_inicio' => $e->getMessage()]);
        }

        return redirect()->route('admin.periodos.show', $periodo->id)
            ->with('mensaje', 'Período creado. Carga sus gastos; las compras de estas fechas entran solas.')
            ->with('icono', 'success');
    }

    public function show($id)
    {
        $ajuste = Ajuste::first();
        $periodo = Periodo::with(['gastos' => fn ($q) => $q->orderBy('tipo')->orderBy('id')])->findOrFail($id);

        // Compras del período, una fila por producto (varias compras del mismo producto se promedian)
        $lineas = DB::table('compra_detalles')
            ->join('compras', 'compras.id', '=', 'compra_detalles.compra_id')
            ->join('productos', 'productos.id', '=', 'compra_detalles.producto_id')
            ->where('compras.periodo_id', $periodo->id)
            ->groupBy('productos.id', 'productos.nombre', 'productos.codigo')
            ->orderBy('productos.nombre')
            ->get([
                'productos.id', 'productos.nombre', 'productos.codigo',
                DB::raw('SUM(compra_detalles.cantidad) AS unidades'),
                DB::raw('SUM(compra_detalles.cantidad * compra_detalles.costo_unitario) AS total'),
            ])
            ->map(function ($l) use ($periodo) {
                $l->costo_compra = $l->unidades > 0 ? $l->total / $l->unidades : 0;
                $l->costo_con_gastos = RepartoGastos::costoConGastos($l->costo_compra, (float) $periodo->factor_viaje, (float) $periodo->factor_fijo);

                return $l;
            });

        $comprasCount = $periodo->compras()->count();

        // Productos cuyo precio de venta ya no corresponde a su costo actual
        $desactualizados = $this->reparto->productosDelPeriodo($periodo)
            ->filter(fn ($p) => round($p->calcularPrecioVenta($ajuste), 2) !== round((float) $p->precio_venta, 2))
            ->count();

        // Solo de referencia: gastos operativos que ya se anotaron en Finanzas en esas fechas
        $gastosFinanzas = (float) MovimientoFinanciero::vigentes()
            ->where('tipo', 'egreso')
            ->whereBetween('fecha', [$periodo->fecha_inicio->toDateString(), $periodo->fecha_fin->toDateString()])
            ->whereHas('categoria', fn ($q) => $q->where('grupo', 'gasto_operativo'))
            ->sum('monto');

        return view('admin.periodos.show', compact('periodo', 'ajuste', 'lineas', 'comprasCount', 'desactualizados', 'gastosFinanzas'));
    }

    public function destroy($id)
    {
        return $this->ejecutar(
            fn () => $this->reparto->eliminar((int) $id),
            redirect()->route('admin.periodos.index'),
            'Período eliminado.'
        );
    }

    public function storeGasto(Request $request, $id)
    {
        $datos = $request->validate([
            'tipo' => 'required|in:' . GastoPeriodo::VIAJE . ',' . GastoPeriodo::FIJO,
            'concepto' => 'required|string|max:100',
            'monto' => 'required|numeric|gt:0|max:9999999999',
        ]);

        return $this->ejecutar(
            fn () => $this->reparto->agregarGasto((int) $id, $datos['tipo'], trim($datos['concepto']), (float) $datos['monto']),
            back(),
            'Gasto agregado y repartido entre los productos del período.'
        );
    }

    public function destroyGasto($id)
    {
        return $this->ejecutar(
            fn () => $this->reparto->quitarGasto((int) $id),
            back(),
            'Gasto eliminado y costos recalculados.'
        );
    }

    public function cerrar($id)
    {
        return $this->ejecutar(
            fn () => $this->reparto->cerrar((int) $id),
            back(),
            'Período cerrado: sus gastos y factores ya no cambiarán.'
        );
    }

    public function aplicarPrecios($id)
    {
        $cambiados = 0;

        return $this->ejecutar(
            function () use ($id, &$cambiados) {
                $cambiados = $this->reparto->aplicarPrecios((int) $id);
            },
            back(),
            fn () => $cambiados === 0
                ? 'Los precios de venta ya estaban al día.'
                : "Se actualizó el precio de venta de {$cambiados} producto(s). Quedó en el historial de precios."
        );
    }

    /**
     * Ejecuta una operación del servicio y convierte los errores de negocio en un mensaje claro.
     * Cualquier otro error sigue su curso normal (la transacción ya hizo rollback).
     *
     * @param  string|\Closure  $exito  mensaje, o función que lo arma después de ejecutar
     */
    private function ejecutar(\Closure $operacion, $destino, $exito)
    {
        try {
            $operacion();
        } catch (\DomainException $e) {
            return back()->with('mensaje', $e->getMessage())->with('icono', 'error');
        }

        return $destino->with('mensaje', $exito instanceof \Closure ? $exito() : $exito)->with('icono', 'success');
    }
}
