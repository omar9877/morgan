<?php

namespace App\Services;

use App\Models\DetalleOrden;
use App\Models\Orden;
use App\Models\User;
use App\Models\Visita;
use App\Support\Ubicaciones;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Estadísticas geográficas: de dónde nos visitan, desde dónde compran, a dónde enviamos y dónde hay más demanda.
 * Las compras son los pedidos pagados y no cancelados (igual que el resto de las estadísticas).
 * Solo usa funciones SQL comunes, para que funcione igual en MySQL y SQLite.
 */
class GeoEstadisticasService
{
    public const SIN_DATO = 'Sin especificar';

    /** Normaliza los filtros: origen (todos|web|mostrador), país y departamento. */
    public function filtros(?string $origen, ?string $pais, ?string $departamento): array
    {
        $origen = in_array($origen, ['web', 'mostrador'], true) ? $origen : 'todos';
        $pais = isset(Ubicaciones::paises()[strtoupper((string) $pais)]) ? strtoupper((string) $pais) : null;
        $departamento = Ubicaciones::esDepartamento($departamento) ? $departamento : null;

        return [$origen, $pais, $departamento];
    }

    public function datos(Carbon $desde, Carbon $hasta, string $origen = 'todos', ?string $pais = null, ?string $departamento = null): array
    {
        $visitas = $this->visitas($desde, $hasta, $pais, $departamento);
        $pedidos = $this->pedidos($desde, $hasta, $origen, $pais, $departamento);
        $unidades = $this->unidades($desde, $hasta, $origen, $pais, $departamento);
        $clientes = $this->clientes($pais, $departamento);

        $claves = collect(array_keys($visitas))->merge(array_keys($pedidos))->merge(array_keys($unidades))->merge(array_keys($clientes))->unique()->values();

        $filas = $claves->map(function ($clave) use ($visitas, $pedidos, $unidades, $clientes) {
            [$paisFila, $depFila] = explode('|', $clave) + [null, null];
            $v = $visitas[$clave] ?? 0;
            $p = $pedidos[$clave] ?? ['pedidos' => 0, 'ingresos' => 0.0];

            return [
                'clave' => $clave,
                'pais' => $paisFila ?: null,
                'departamento' => $depFila ?: null,
                'nombre' => $this->nombre($paisFila ?: null, $depFila ?: null),
                'capital' => Ubicaciones::capital($depFila ?: null),
                'visitas' => $v,
                'clientes' => $clientes[$clave] ?? 0,
                'pedidos' => $p['pedidos'],
                'ingresos' => round($p['ingresos'], 2),
                'unidades' => $unidades[$clave] ?? 0,
                'ticket' => $p['pedidos'] > 0 ? round($p['ingresos'] / $p['pedidos'], 2) : 0.0,
                'conversion' => $v > 0 ? round(min(100, $p['pedidos'] / $v * 100), 1) : null,
            ];
        })->sortBy([['ingresos', 'desc'], ['pedidos', 'desc'], ['visitas', 'desc']])->values();

        $totalVisitas = $filas->sum('visitas');
        $totalPedidos = $filas->sum('pedidos');
        $totalIngresos = round($filas->sum('ingresos'), 2);

        $filas = $filas->map(function ($f) use ($totalVisitas, $totalIngresos) {
            $f['pct_visitas'] = $totalVisitas > 0 ? round($f['visitas'] / $totalVisitas * 100, 1) : 0;
            $f['pct_ingresos'] = $totalIngresos > 0 ? round($f['ingresos'] / $totalIngresos * 100, 1) : 0;

            return $f;
        });

        $bolivia = $filas->where('pais', 'BO')->whereNotNull('departamento')->values();
        $paises = $this->porPais($filas);

        // Departamentos de Bolivia sin movimiento también aparecen (con ceros) para ver dónde falta presencia
        $completos = collect(Ubicaciones::departamentos())->map(function ($capital, $dep) use ($bolivia) {
            return $bolivia->firstWhere('departamento', $dep) ?? [
                'clave' => "BO|{$dep}", 'pais' => 'BO', 'departamento' => $dep, 'nombre' => $dep, 'capital' => $capital,
                'visitas' => 0, 'clientes' => 0, 'pedidos' => 0, 'ingresos' => 0.0, 'unidades' => 0, 'ticket' => 0.0,
                'conversion' => null, 'pct_visitas' => 0, 'pct_ingresos' => 0,
            ];
        })->sortBy([['ingresos', 'desc'], ['pedidos', 'desc'], ['visitas', 'desc']])->values();

        $lider = fn ($coleccion, $campo) => ($fila = $coleccion->sortByDesc($campo)->first()) && $fila[$campo] > 0 ? $fila : null;

        return [
            'rango' => ['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(), 'origen' => $origen, 'pais' => $pais, 'departamento' => $departamento],
            'kpis' => [
                'visitas' => $totalVisitas,
                'pedidos' => $totalPedidos,
                'ingresos' => $totalIngresos,
                'unidades' => $filas->sum('unidades'),
                'clientes' => $filas->sum('clientes'),
                'conversion' => $totalVisitas > 0 ? round(min(100, $totalPedidos / $totalVisitas * 100), 1) : null,
                'depto_visitas' => $lider($completos, 'visitas')['nombre'] ?? null,
                'depto_compras' => $lider($completos, 'pedidos')['nombre'] ?? null,
                'depto_demanda' => $lider($completos, 'unidades')['nombre'] ?? null,
                'pais_pedidos' => $lider($paises, 'pedidos')['nombre'] ?? null,
                'sin_ubicacion_visitas' => (int) ($filas->firstWhere('clave', '|')['visitas'] ?? 0),
            ],
            'departamentos' => $completos->all(),
            'paises' => $paises->all(),
            'destinos' => $filas->where('pedidos', '>', 0)->sortByDesc('pedidos')->take(10)->values()->all(),
            'sucursales' => $this->candidatos($completos),
            'productos' => $this->productosPorDemanda($desde, $hasta, $origen, $pais, $departamento),
            'serie' => $this->serieDiaria($desde, $hasta, $origen, $pais, $departamento),
        ];
    }

    private function nombre(?string $pais, ?string $departamento): string
    {
        if ($pais === 'BO' && $departamento) {
            return $departamento;
        }

        return $pais ? Ubicaciones::nombrePais($pais) : self::SIN_DATO;
    }

    /** País → totales (Bolivia agrupa todos sus departamentos). */
    private function porPais($filas)
    {
        return $filas->groupBy(fn ($f) => $f['pais'] ?: '')->map(function ($grupo, $pais) {
            $pedidos = $grupo->sum('pedidos');
            $ingresos = round($grupo->sum('ingresos'), 2);
            $visitas = $grupo->sum('visitas');

            return [
                'pais' => $pais ?: null,
                'nombre' => $pais ? Ubicaciones::nombrePais($pais) : self::SIN_DATO,
                'visitas' => $visitas,
                'clientes' => $grupo->sum('clientes'),
                'pedidos' => $pedidos,
                'ingresos' => $ingresos,
                'unidades' => $grupo->sum('unidades'),
                'conversion' => $visitas > 0 ? round(min(100, $pedidos / $visitas * 100), 1) : null,
            ];
        })->sortBy([['pedidos', 'desc'], ['visitas', 'desc']])->values();
    }

    /**
     * Departamentos con más demanda para evaluar una sucursal. Puntaje (0-100) = 40% ingresos, 25% pedidos,
     * 20% visitas y 15% clientes, cada uno respecto al departamento que más tiene.
     */
    private function candidatos($departamentos): array
    {
        $max = fn ($campo) => max(1, (float) $departamentos->max($campo));

        return $departamentos->map(function ($d) use ($max) {
            $puntaje = 40 * $d['ingresos'] / $max('ingresos') + 25 * $d['pedidos'] / $max('pedidos')
                + 20 * $d['visitas'] / $max('visitas') + 15 * $d['clientes'] / $max('clientes');

            return $d + ['puntaje' => round($puntaje, 1)];
        })->filter(fn ($d) => $d['puntaje'] > 0)->sortByDesc('puntaje')->take(5)->values()->all();
    }

    // ------------------------------------------------------------------ Consultas

    /** @return array<string, int> clave "PAIS|Departamento" → visitas */
    private function visitas(Carbon $desde, Carbon $hasta, ?string $pais, ?string $departamento): array
    {
        $consulta = Visita::query()->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()]);
        $this->filtrarLugar($consulta, 'visitas', $pais, $departamento);

        return $consulta->select('pais', 'departamento', DB::raw('COUNT(*) as total'))->groupBy('pais', 'departamento')->get()
            ->mapWithKeys(fn ($f) => [$this->clave($f->pais, $f->departamento) => (int) $f->total])->all();
    }

    /** @return array<string, array{pedidos: int, ingresos: float}> */
    private function pedidos(Carbon $desde, Carbon $hasta, string $origen, ?string $pais, ?string $departamento): array
    {
        $consulta = Orden::vendidas()->whereBetween('ordens.created_at', [$desde, $hasta]);
        $this->filtrarOrigen($consulta, $origen);
        $this->filtrarLugar($consulta, 'ordens', $pais, $departamento);

        return $consulta->select('pais', 'departamento', DB::raw('COUNT(*) as pedidos'), DB::raw('COALESCE(SUM(total_base), 0) as ingresos'))
            ->groupBy('pais', 'departamento')->get()
            ->mapWithKeys(fn ($f) => [$this->clave($f->pais, $f->departamento) => ['pedidos' => (int) $f->pedidos, 'ingresos' => (float) $f->ingresos]])->all();
    }

    /** @return array<string, int> unidades vendidas por lugar */
    private function unidades(Carbon $desde, Carbon $hasta, string $origen, ?string $pais, ?string $departamento): array
    {
        $consulta = DetalleOrden::query()->join('ordens', 'ordens.id', '=', 'detalle_ordens.orden_id')
            ->where('ordens.estado_pago', Orden::PAGO_COMPLETADO)->where('ordens.estado_orden', '!=', 'Cancelada')
            ->whereBetween('ordens.created_at', [$desde, $hasta]);
        $this->filtrarOrigen($consulta, $origen, 'ordens.origen');
        $this->filtrarLugar($consulta, 'ordens', $pais, $departamento);

        return $consulta->select('ordens.pais', 'ordens.departamento', DB::raw('SUM(detalle_ordens.cantidad) as unidades'))
            ->groupBy('ordens.pais', 'ordens.departamento')->get()
            ->mapWithKeys(fn ($f) => [$this->clave($f->pais, $f->departamento) => (int) $f->unidades])->all();
    }

    /** Clientes registrados por lugar. */
    private function clientes(?string $pais, ?string $departamento): array
    {
        $consulta = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'CLIENTE'));

        if ($pais) {
            $consulta->where('pais', $pais);
        }
        if ($departamento) {
            $consulta->where('departamento', $departamento);
        }

        return $consulta->select('pais', 'departamento', DB::raw('COUNT(*) as total'))->groupBy('pais', 'departamento')->get()
            ->mapWithKeys(fn ($f) => [$this->clave($f->pais ?: ($f->departamento ? 'BO' : null), $f->departamento) => (int) $f->total])->all();
    }

    /** Productos más pedidos en el lugar elegido (o en todos). */
    private function productosPorDemanda(Carbon $desde, Carbon $hasta, string $origen, ?string $pais, ?string $departamento): array
    {
        $consulta = DetalleOrden::query()->join('ordens', 'ordens.id', '=', 'detalle_ordens.orden_id')
            ->join('productos', 'productos.id', '=', 'detalle_ordens.producto_id')
            ->where('ordens.estado_pago', Orden::PAGO_COMPLETADO)->where('ordens.estado_orden', '!=', 'Cancelada')
            ->whereBetween('ordens.created_at', [$desde, $hasta]);
        $this->filtrarOrigen($consulta, $origen, 'ordens.origen');
        $this->filtrarLugar($consulta, 'ordens', $pais, $departamento);

        return $consulta->select('productos.id', 'productos.nombre', DB::raw('SUM(detalle_ordens.cantidad) as unidades'), DB::raw('SUM(detalle_ordens.cantidad * detalle_ordens.precio) as ingresos'))
            ->groupBy('productos.id', 'productos.nombre')->orderByDesc('unidades')->limit(8)->get()
            ->map(fn ($f) => ['id' => $f->id, 'nombre' => $f->nombre, 'unidades' => (int) $f->unidades, 'ingresos' => round((float) $f->ingresos, 2)])->all();
    }

    /** Visitas y pedidos por día, para ver la evolución. */
    private function serieDiaria(Carbon $desde, Carbon $hasta, string $origen, ?string $pais, ?string $departamento): array
    {
        $dias = [];
        for ($d = $desde->copy()->startOfDay(); $d->lte($hasta); $d->addDay()) {
            $dias[$d->toDateString()] = ['visitas' => 0, 'pedidos' => 0];
            if (count($dias) > 400) {
                break;
            }
        }

        $v = Visita::query()->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()]);
        $this->filtrarLugar($v, 'visitas', $pais, $departamento);
        foreach ($v->select('fecha', DB::raw('COUNT(*) as total'))->groupBy('fecha')->get() as $f) {
            $k = Carbon::parse($f->fecha)->toDateString();
            if (isset($dias[$k])) {
                $dias[$k]['visitas'] = (int) $f->total;
            }
        }

        $o = Orden::vendidas()->whereBetween('ordens.created_at', [$desde, $hasta]);
        $this->filtrarOrigen($o, $origen);
        $this->filtrarLugar($o, 'ordens', $pais, $departamento);
        foreach ($o->select('created_at')->get() as $orden) {
            $k = $orden->created_at->toDateString();
            if (isset($dias[$k])) {
                $dias[$k]['pedidos']++;
            }
        }

        return ['etiquetas' => array_keys($dias), 'visitas' => array_column($dias, 'visitas'), 'pedidos' => array_column($dias, 'pedidos')];
    }

    private function filtrarOrigen($consulta, string $origen, string $columna = 'origen'): void
    {
        if ($origen === 'web') {
            $consulta->where($columna, 'web');
        } elseif ($origen === 'mostrador') {
            $consulta->where($columna, 'mostrador');
        }
    }

    private function filtrarLugar($consulta, string $tabla, ?string $pais, ?string $departamento): void
    {
        if ($pais) {
            $consulta->where("{$tabla}.pais", $pais);
        }
        if ($departamento) {
            $consulta->where("{$tabla}.departamento", $departamento);
        }
    }

    private function clave(?string $pais, ?string $departamento): string
    {
        // Un departamento siempre es de Bolivia
        return ($pais ?: ($departamento ? 'BO' : '')) . '|' . ($departamento ?: '');
    }
}
