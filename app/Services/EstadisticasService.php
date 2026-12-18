<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\MovimientoFinanciero;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Cálculos de ventas, finanzas y productos para los gráficos y reportes.
 * Todo sale de las ventas pagadas (no pendientes ni canceladas), en la moneda base,
 * y descuenta las devoluciones.
 *
 *   Ventas netas     = ventas pagadas - reembolsos
 *   Costo de ventas  = costo de lo vendido - costo de lo devuelto que volvió al inventario
 *   Beneficio neto   = ventas netas - costo de ventas - mermas - gastos operativos
 *
 * Las COMPRAS de mercancía mueven dinero (saldo) pero no restan al beneficio: su costo
 * entra a la ganancia recién cuando el producto se vende.
 * Se evitan funciones SQL propias de un motor, para que funcione igual en MySQL y SQLite.
 */
class EstadisticasService
{
    public const AGRUPACIONES = ['dia', 'semana', 'mes', 'anio'];

    /** Normaliza el rango pedido (por defecto, los últimos 30 días). */
    public function rango(?string $desde, ?string $hasta, ?string $agrupar): array
    {
        try {
            $fin = $hasta ? Carbon::parse($hasta)->endOfDay() : now()->endOfDay();
            $inicio = $desde ? Carbon::parse($desde)->startOfDay() : $fin->copy()->subDays(29)->startOfDay();
        } catch (\Throwable $e) {
            $fin = now()->endOfDay();
            $inicio = $fin->copy()->subDays(29)->startOfDay();
        }

        if ($inicio->gt($fin)) {
            [$inicio, $fin] = [$fin->copy()->startOfDay(), $inicio->copy()->endOfDay()];
        }

        $agrupar = in_array($agrupar, self::AGRUPACIONES, true) ? $agrupar : 'dia';

        // Evita gráficos con cientos de barras
        if ($agrupar === 'dia' && $inicio->diffInDays($fin) > 120) {
            $agrupar = 'semana';
        }
        if ($agrupar === 'semana' && $inicio->diffInDays($fin) > 900) {
            $agrupar = 'mes';
        }

        return [$inicio, $fin, $agrupar];
    }

    public function datos(Carbon $desde, Carbon $hasta, string $agrupar, bool $comparar = false): array
    {
        $actual = $this->serie($desde, $hasta, $agrupar);
        $resultado = [
            'rango' => ['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(), 'agrupar' => $agrupar],
            'etiquetas' => $actual['etiquetas'],
            'ventas' => ['pedidos' => $actual['pedidos'], 'brutas' => $actual['brutas'], 'netas' => $actual['netas']],
            'finanzas' => [
                'ingresos' => $actual['netas'], 'costos' => $actual['costo_ventas'],
                'gastos' => $actual['gastos'], 'beneficio' => $actual['beneficio'],
            ],
            'totales' => $this->totales($actual),
            'comparacion' => null,
        ];

        if ($comparar) {
            $dias = $desde->diffInDays($hasta) + 1;
            $prevHasta = $desde->copy()->subDay()->endOfDay();
            $prevDesde = $prevHasta->copy()->subDays($dias - 1)->startOfDay();
            $previa = $this->serie($prevDesde, $prevHasta, $agrupar);

            $resultado['comparacion'] = [
                'rango' => ['desde' => $prevDesde->toDateString(), 'hasta' => $prevHasta->toDateString()],
                'etiquetas' => $previa['etiquetas'],
                'netas' => $previa['netas'],
                'beneficio' => $previa['beneficio'],
                'totales' => $this->totales($previa),
            ];
        }

        $productos = $this->productos($desde, $hasta);
        unset($productos['todos']);   // la lista completa solo la usan los reportes

        return $resultado + $productos;
    }

    /** Serie por períodos: ventas, devoluciones, costos, gastos y beneficio. */
    public function serie(Carbon $desde, Carbon $hasta, string $agrupar): array
    {
        $claves = [];
        $etiquetas = [];
        $cursor = $this->inicioDe($desde, $agrupar);

        while ($cursor->lte($hasta)) {
            $claves[] = $this->clave($cursor, $agrupar);
            $etiquetas[] = $this->etiqueta($cursor, $agrupar);
            $cursor = $this->siguiente($cursor, $agrupar);
        }

        $vacio = array_fill_keys($claves, 0.0);
        $pedidos = array_fill_keys($claves, []);
        $brutas = $costoVentas = $reembolsos = $costoDevuelto = $mermas = $gastos = $compras = $vacio;

        // Ventas
        foreach ($this->lineasVendidas($desde, $hasta) as $l) {
            $k = $this->clave(Carbon::parse($l->pagado_at), $agrupar);
            if (! isset($vacio[$k])) {
                continue;
            }
            $brutas[$k] += $l->cantidad * $l->precio;
            $costoVentas[$k] += $l->cantidad * (float) $l->costo;
            $pedidos[$k][$l->orden_id] = true;
        }

        // Devoluciones
        $devs = DB::table('devoluciones')->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->get(['fecha', 'monto_reembolsado']);
        foreach ($devs as $d) {
            $k = $this->clave(Carbon::parse($d->fecha), $agrupar);
            if (isset($vacio[$k])) {
                $reembolsos[$k] += (float) $d->monto_reembolsado;
            }
        }
        $reingresos = DB::table('devolucion_detalles as dd')->join('devoluciones as dv', 'dv.id', '=', 'dd.devolucion_id')
            ->where('dd.vuelve_al_inventario', true)
            ->whereBetween('dv.fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->get(['dv.fecha', 'dd.cantidad', 'dd.costo']);
        foreach ($reingresos as $r) {
            $k = $this->clave(Carbon::parse($r->fecha), $agrupar);
            if (isset($vacio[$k])) {
                $costoDevuelto[$k] += $r->cantidad * (float) $r->costo;
            }
        }

        // Mermas (productos dañados o perdidos). La devolución dañada ya queda en el costo de ventas.
        $perdidas = MovimientoInventario::where('tipo', MovimientoInventario::MERMA)->whereBetween('created_at', [$desde, $hasta])->get(['created_at', 'unidades', 'costo_unitario']);
        foreach ($perdidas as $m) {
            $k = $this->clave($m->created_at, $agrupar);
            if (isset($vacio[$k])) {
                $mermas[$k] += $m->unidades * (float) $m->costo_unitario;
            }
        }

        // Gastos operativos y compras
        $egresos = MovimientoFinanciero::vigentes()->where('tipo', 'egreso')
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->with('categoria')->get();
        foreach ($egresos as $e) {
            $k = $this->clave($e->fecha, $agrupar);
            if (! isset($vacio[$k])) {
                continue;
            }
            if ($e->categoria->grupo === 'gasto_operativo') {
                $gastos[$k] += (float) $e->monto;
            } elseif ($e->categoria->grupo === 'compra') {
                $compras[$k] += (float) $e->monto;
            }
        }

        $salida = ['etiquetas' => $etiquetas];
        foreach (['pedidos', 'brutas', 'reembolsos', 'netas', 'costo_ventas', 'mermas', 'gastos', 'compras', 'beneficio'] as $c) {
            $salida[$c] = [];
        }

        foreach ($claves as $k) {
            $netas = $brutas[$k] - $reembolsos[$k];
            $costo = $costoVentas[$k] - $costoDevuelto[$k];
            $salida['pedidos'][] = count($pedidos[$k]);
            $salida['brutas'][] = round($brutas[$k], 2);
            $salida['reembolsos'][] = round($reembolsos[$k], 2);
            $salida['netas'][] = round($netas, 2);
            $salida['costo_ventas'][] = round($costo, 2);
            $salida['mermas'][] = round($mermas[$k], 2);
            $salida['gastos'][] = round($gastos[$k], 2);
            $salida['compras'][] = round($compras[$k], 2);
            $salida['beneficio'][] = round($netas - $costo - $mermas[$k] - $gastos[$k], 2);
        }

        return $salida;
    }

    public function totales(array $serie): array
    {
        $suma = fn (string $c) => round(array_sum($serie[$c]), 2);
        $netas = $suma('netas');
        $beneficio = $suma('beneficio');

        return [
            'pedidos' => (int) array_sum($serie['pedidos']),
            'ventas_brutas' => $suma('brutas'),
            'reembolsos' => $suma('reembolsos'),
            'ingresos' => $netas,
            'costo_ventas' => $suma('costo_ventas'),
            'mermas' => $suma('mermas'),
            'gastos_operativos' => $suma('gastos'),
            'compras' => $suma('compras'),
            'beneficio_neto' => $beneficio,
            'margen' => $netas > 0 ? round($beneficio / $netas * 100, 2) : 0.0,
        ];
    }

    /** Rendimiento de productos y categorías en el período. */
    public function productos(Carbon $desde, Carbon $hasta): array
    {
        $porProducto = [];
        $sinCosto = 0;

        foreach ($this->lineasVendidas($desde, $hasta) as $l) {
            $p = &$porProducto[$l->producto_id];
            $p ??= ['unidades' => 0, 'ingresos' => 0.0, 'costo' => 0.0];
            $p['unidades'] += $l->cantidad;
            $p['ingresos'] += $l->cantidad * $l->precio;
            $p['costo'] += $l->cantidad * (float) $l->costo;
            if ($l->costo === null) {
                $sinCosto++;
            }
            unset($p);
        }

        $devueltas = DB::table('devolucion_detalles as dd')->join('devoluciones as dv', 'dv.id', '=', 'dd.devolucion_id')
            ->whereBetween('dv.fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->get(['dd.producto_id', 'dd.cantidad', 'dd.precio', 'dd.costo', 'dd.vuelve_al_inventario']);
        foreach ($devueltas as $d) {
            $p = &$porProducto[$d->producto_id];
            $p ??= ['unidades' => 0, 'ingresos' => 0.0, 'costo' => 0.0];
            $p['unidades'] -= $d->cantidad;
            $p['ingresos'] -= $d->cantidad * $d->precio;
            if ($d->vuelve_al_inventario) {
                $p['costo'] -= $d->cantidad * (float) $d->costo;
            }
            unset($p);
        }

        $productos = Producto::withTrashed()->with('categoria')->get();
        $filas = $productos->map(function (Producto $p) use ($porProducto) {
            $d = $porProducto[$p->id] ?? ['unidades' => 0, 'ingresos' => 0.0, 'costo' => 0.0];

            return [
                'id' => $p->id,
                'nombre' => $p->nombre . ($p->trashed() ? ' (eliminado)' : ''),
                'categoria_id' => $p->categoria_id,
                'categoria' => optional($p->categoria)->nombre ?? 'Sin categoría',
                'activo' => ! $p->trashed(),
                'stock' => $p->stock,
                'unidades' => (int) $d['unidades'],
                'ingresos' => round($d['ingresos'], 2),
                'beneficio' => round($d['ingresos'] - $d['costo'], 2),
                'estrellas' => $p->estrellas,
                'puntaje' => $p->puntaje_popularidad !== null ? (float) $p->puntaje_popularidad : null,
            ];
        });

        $vendidos = $filas->where('unidades', '>', 0);
        $top = fn ($coleccion, string $campo, int $n = 10, bool $desc = true) => ($desc ? $coleccion->sortByDesc($campo) : $coleccion->sortBy($campo))->take($n)->values()->all();

        $categorias = $filas->groupBy('categoria')->map(fn ($g, $nombre) => [
            'categoria' => $nombre,
            'unidades' => (int) $g->sum('unidades'),
            'ingresos' => round($g->sum('ingresos'), 2),
            'beneficio' => round($g->sum('beneficio'), 2),
        ])->sortByDesc('ingresos')->values()->all();

        return [
            'productos' => [
                'mas_vendidos' => $top($vendidos, 'unidades'),
                'menos_movimiento' => $top($filas->where('activo', true), 'unidades', 10, false),
                'mas_ingresos' => $top($vendidos, 'ingresos'),
                'mas_rentables' => $top($vendidos, 'beneficio'),
                'populares' => $top($filas->whereNotNull('puntaje'), 'puntaje'),
            ],
            'todos' => $filas->values()->all(),
            'categorias' => $categorias,
            'lineas_sin_costo' => $sinCosto,
        ];
    }

    /** Líneas de ventas pagadas en el período (una fila por producto de cada pedido). */
    public function lineasVendidas(Carbon $desde, Carbon $hasta)
    {
        return DB::table('detalle_ordens as d')
            ->join('ordens as o', 'o.id', '=', 'd.orden_id')
            ->where('o.estado_pago', 'COMPLETED')
            ->where('o.estado_orden', '!=', 'Cancelada')
            ->whereBetween('o.pagado_at', [$desde->toDateTimeString(), $hasta->toDateTimeString()])
            ->get(['o.id as orden_id', 'o.pagado_at', 'd.producto_id', 'd.cantidad', 'd.precio', 'd.costo']);
    }

    private function inicioDe(Carbon $f, string $agrupar): Carbon
    {
        return match ($agrupar) {
            'semana' => $f->copy()->startOfWeek(),
            'mes' => $f->copy()->startOfMonth(),
            'anio' => $f->copy()->startOfYear(),
            default => $f->copy()->startOfDay(),
        };
    }

    private function siguiente(Carbon $f, string $agrupar): Carbon
    {
        return match ($agrupar) {
            'semana' => $f->copy()->addWeek(),
            'mes' => $f->copy()->addMonthNoOverflow(),
            'anio' => $f->copy()->addYear(),
            default => $f->copy()->addDay(),
        };
    }

    private function clave(Carbon $f, string $agrupar): string
    {
        return match ($agrupar) {
            'semana' => $f->copy()->startOfWeek()->format('Y-m-d'),
            'mes' => $f->format('Y-m'),
            'anio' => $f->format('Y'),
            default => $f->format('Y-m-d'),
        };
    }

    private function etiqueta(Carbon $f, string $agrupar): string
    {
        return match ($agrupar) {
            'semana' => 'Sem. ' . $f->copy()->startOfWeek()->format('d/m'),
            'mes' => $f->format('m/Y'),
            'anio' => $f->format('Y'),
            default => $f->format('d/m'),
        };
    }
}
