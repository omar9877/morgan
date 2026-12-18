<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Support\Facades\DB;

/**
 * Popularidad real de los productos a partir del historial de ventas (últimos 90 días).
 *
 * Puntaje (0-100) = 50 % unidades vendidas + 30 % frecuencia de compra (pedidos distintos)
 *                 + 20 % tendencia (ventas de los últimos 30 días frente al ritmo de los 90).
 * Cada componente es un percentil dentro del catálogo con ventas. Las estrellas salen del puntaje:
 * 5 si pasa de 80, 4 de 60, 3 de 40, 2 de 20 y 1 en el resto. Con menos de 2 pedidos en el período
 * un producto aún no tiene historial suficiente y queda sin estrellas ("Nuevo").
 */
class MetricasService
{
    public const MIN_PEDIDOS = 2;

    public function recalcular(): int
    {
        $hoy = now();
        $desde90 = $hoy->copy()->subDays(90);
        $desde30 = $hoy->copy()->subDays(30);

        $lineas = DB::table('detalle_ordens as d')
            ->join('ordens as o', 'o.id', '=', 'd.orden_id')
            ->where('o.estado_pago', 'COMPLETED')
            ->where('o.estado_orden', '!=', 'Cancelada')
            ->where('o.pagado_at', '>=', $desde90)
            ->select('d.producto_id', 'd.orden_id', 'd.cantidad', 'o.pagado_at')
            ->get();

        $devueltas = DB::table('devolucion_detalles as dd')
            ->join('devoluciones as dv', 'dv.id', '=', 'dd.devolucion_id')
            ->where('dv.fecha', '>=', $desde90->toDateString())
            ->groupBy('dd.producto_id')
            ->select('dd.producto_id', DB::raw('SUM(dd.cantidad) as total'))
            ->pluck('total', 'producto_id');

        $datos = [];
        foreach ($lineas->groupBy('producto_id') as $productoId => $grupo) {
            $unidades = max(0, (int) $grupo->sum('cantidad') - (int) ($devueltas[$productoId] ?? 0));
            $u30 = (int) $grupo->filter(fn ($l) => $l->pagado_at >= $desde30->toDateTimeString())->sum('cantidad');
            $datos[$productoId] = [
                'unidades' => $unidades,
                'pedidos' => $grupo->pluck('orden_id')->unique()->count(),
                'u30' => $u30,
                'tendencia' => $unidades > 0 ? $u30 / max(1.0, $unidades / 3) : 0.0,
            ];
        }

        $conHistorial = array_filter($datos, fn ($d) => $d['pedidos'] >= self::MIN_PEDIDOS);
        $pU = $this->percentiles(array_map(fn ($d) => $d['unidades'], $conHistorial));
        $pF = $this->percentiles(array_map(fn ($d) => $d['pedidos'], $conHistorial));
        $pT = $this->percentiles(array_map(fn ($d) => $d['tendencia'], $conHistorial));

        $actualizados = 0;
        $ahora = now();

        foreach (Producto::withTrashed()->pluck('id') as $id) {
            $d = $datos[$id] ?? null;
            $puntaje = null;
            $estrellas = null;

            if ($d && isset($conHistorial[$id])) {
                $puntaje = round(0.5 * $pU[$id] + 0.3 * $pF[$id] + 0.2 * $pT[$id], 2);
                $estrellas = $puntaje >= 80 ? 5 : ($puntaje >= 60 ? 4 : ($puntaje >= 40 ? 3 : ($puntaje >= 20 ? 2 : 1)));
            }

            DB::table('productos')->where('id', $id)->update([
                'estrellas' => $estrellas,
                'puntaje_popularidad' => $puntaje,
                'venta_diaria' => $d ? round($d['u30'] / 30, 3) : 0,
                'vendidas_90d' => $d['unidades'] ?? 0,
                'metricas_at' => $ahora,
            ]);
            $actualizados++;
        }

        return $actualizados;
    }

    /** Percentil (0-100) de cada valor dentro del conjunto; los empates comparten el punto medio. */
    private function percentiles(array $valores): array
    {
        $n = count($valores);
        $resultado = [];

        foreach ($valores as $id => $v) {
            $menores = 0;
            $iguales = 0;
            foreach ($valores as $otro) {
                if ($otro < $v) {
                    $menores++;
                } elseif ($otro == $v) {
                    $iguales++;
                }
            }
            $resultado[$id] = $n > 0 ? (($menores + $iguales / 2) / $n) * 100 : 0;
        }

        return $resultado;
    }
}
