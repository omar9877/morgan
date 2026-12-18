<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Services\EstadisticasService;
use App\Services\GeoEstadisticasService;
use Illuminate\Http\Request;

class EstadisticasController extends Controller
{
    public function __construct(private EstadisticasService $servicio, private GeoEstadisticasService $geo)
    {
    }

    public function index()
    {
        return view('admin.estadisticas.index', ['ajuste' => Ajuste::first()]);
    }

    /** Datos JSON para los gráficos de Chart.js (filtros: desde, hasta, agrupar, comparar). */
    public function datos(Request $request)
    {
        [$desde, $hasta, $agrupar] = $this->servicio->rango($request->desde, $request->hasta, $request->agrupar);

        return response()->json($this->servicio->datos($desde, $hasta, $agrupar, $request->boolean('comparar')));
    }

    /** Geografía de clientes: visitas, compras, destinos y demanda por departamento y país. */
    public function geografia()
    {
        return view('admin.geografia.index', ['ajuste' => Ajuste::first()]);
    }

    public function geografiaDatos(Request $request)
    {
        [$desde, $hasta] = $this->servicio->rango($request->desde, $request->hasta, 'dia');
        [$origen, $pais, $departamento] = $this->geo->filtros($request->origen, $request->pais, $request->departamento);

        return response()->json($this->geo->datos($desde, $hasta, $origen, $pais, $departamento));
    }
}
