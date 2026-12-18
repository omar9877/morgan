<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\SimCorrida;
use App\Support\Simulacion\MotorSimulacion;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Simulación del negocio: lee los productos reales (solo lectura), corre el motor y guarda el resultado
 * en las tablas sim_*. NUNCA escribe en ordenes, inventario, compras ni finanzas.
 */
class SimulacionService
{
    public const MAX_CORRIDAS = 20;
    public const MAX_PRODUCTOS = 30;
    public const MAX_REPLICAS = 500;
    /** Tope de trabajo (réplicas × días × productos × 3 políticas) para que la página no se quede pensando. */
    public const MAX_CARGA = 16_000_000;

    /** Demanda base (unidades por día antes del multiplicador) cuando el producto aún no tiene ventas reales. */
    private const DEMANDA_SUPUESTA = [5 => 2.0, 4 => 1.25, 3 => 0.75, 2 => 0.30, 1 => 0.15];

    public function __construct(private MotorSimulacion $motor)
    {
    }

    /**
     * Productos reales convertidos a la forma que usa el motor (solo lectura).
     *
     * @return array<int, array<string,mixed>>
     */
    public function productosBase(int $max, string $stockInicial, array $parametros = [], ?array $ids = null): array
    {
        $p = MotorSimulacion::parametros($parametros);
        $mMedio = MotorSimulacion::multiplicadorMedio($p);

        $productos = Producto::query()
            ->where('precio_venta', '>', 0)
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->orderByDesc('venta_diaria')->orderByDesc('estrellas')->orderBy('id')
            ->limit(max(1, min($max, self::MAX_PRODUCTOS)))
            ->get();

        $lista = [];
        foreach ($productos as $prod) {
            $estrellas = (int) ($prod->estrellas ?: 3);
            $real = (float) $prod->venta_diaria > 0;
            $lam = $real ? (float) $prod->venta_diaria / $mMedio : (self::DEMANDA_SUPUESTA[$estrellas] ?? 0.5);

            $costo = (float) $prod->costo_total;
            if ($costo <= 0) {
                $costo = (float) $prod->precio_compra;
            }

            $lista[] = [
                'id' => $prod->id,
                'nombre' => $prod->nombre,
                'costo' => round($costo, 2),
                'precio' => (float) $prod->precio_venta,
                'stock0' => $stockInicial === 'real' ? max(0, (int) $prod->stock) : (int) ceil($lam * $mMedio * $p['cobertura']),
                'lam' => round($lam, 4),
                'estrellas' => $estrellas,
                'stock_min' => (int) ($prod->stock_minimo ?: 5),
                'dias_rep' => (int) ($prod->dias_reposicion ?: 4),
                'demanda_origen' => $real ? 'real' : 'supuesta',
            ];
        }

        return $lista;
    }

    public function carga(int $replicas, int $dias, int $productos): int
    {
        return $replicas * $dias * $productos * 3;
    }

    /**
     * @param  array<string,mixed>  $datos  parámetros ya validados (ver SimulacionController)
     */
    public function ejecutar(array $datos, ?int $usuarioId): SimCorrida
    {
        if (SimCorrida::count() >= self::MAX_CORRIDAS) {
            throw new InvalidArgumentException('Ya hay ' . self::MAX_CORRIDAS . ' simulaciones guardadas. Elimina alguna o usa "Deshacer toda la simulación".');
        }

        // La simulación parte de hoy, así que no hay días de calentamiento
        $parametros = MotorSimulacion::parametros(array_merge($datos['parametros'] ?? [], [
            'dias' => (int) $datos['dias'],
            'replicas' => (int) $datos['replicas'],
            'semilla' => (int) $datos['semilla'],
            'calentamiento' => 0,
        ]));

        $productos = $this->productosBase((int) $datos['max_productos'], $datos['stock_inicial'], $parametros, $datos['productos_ids'] ?? null);
        if ($productos === []) {
            throw new InvalidArgumentException('No hay productos con precio de venta para simular. Crea o activa productos primero.');
        }
        if ($this->carga($parametros['replicas'], $parametros['dias'], count($productos)) > self::MAX_CARGA) {
            throw new InvalidArgumentException('La simulación es demasiado grande. Reduce las réplicas, los días o la cantidad de productos.');
        }

        @set_time_limit(180);
        $politica = $datos['politica'];

        // Modelo A: inventario y ventas (3 políticas con los mismos datos aleatorios)
        $a = $this->motor->experimento($productos, $parametros, $politica);

        // Modelo B: cola de atención después de una transmisión
        $pico = (float) $datos['pedidos_pico'];
        $perfil = [$pico, $pico / 2, $pico / 4, $pico / 8];
        $repsCola = (int) $datos['replicas_cola'];
        $cola = [
            'manual' => $this->motor->simularCola(1, (float) $datos['servicio_manual'], $repsCola, $parametros['semilla'] + 5, $perfil),
            'sistema' => $this->motor->simularCola(1, (float) $datos['servicio_sistema'], $repsCola, $parametros['semilla'] + 5, $perfil),
            'sistema_vendedor' => $this->motor->simularCola(2, (float) $datos['servicio_sistema'], $repsCola, $parametros['semilla'] + 5, $perfil),
        ];

        // Modelo C: riesgo de la inversión (Monte Carlo)
        $riesgo = $this->motor->montecarlo(
            [(float) $datos['inv_min'], (float) $datos['inv_moda'], (float) $datos['inv_max']],
            [(float) $datos['ben_min'], (float) $datos['ben_moda'], (float) $datos['ben_max']],
            20000,
            $parametros['semilla'] + 3
        );

        $nombres = array_column($productos, 'nombre');
        $resultados = [
            'politicas' => $a['politicas'],
            'diferencias' => $a['diferencias'],
            'por_producto' => $a['por_producto'],
            'nombres' => $nombres,
            'cola' => $cola,
            'perfil_cola' => $perfil,
            'riesgo' => $riesgo,
            'riesgo_parametros' => [
                'inversion' => [(float) $datos['inv_min'], (float) $datos['inv_moda'], (float) $datos['inv_max']],
                'beneficio' => [(float) $datos['ben_min'], (float) $datos['ben_moda'], (float) $datos['ben_max']],
            ],
            'verificacion' => $a['verificacion'],
        ];

        return DB::transaction(function () use ($datos, $parametros, $productos, $resultados, $a, $politica, $usuarioId) {
            $corrida = SimCorrida::create([
                'nombre' => $datos['nombre'] ?: 'Simulación ' . now()->format('d/m/Y H:i'),
                'politica' => $politica,
                'dias' => $parametros['dias'],
                'replicas' => $parametros['replicas'],
                'semilla' => $parametros['semilla'],
                'parametros' => $parametros + ['stock_inicial' => $datos['stock_inicial']],
                'productos' => $productos,
                'resultados' => $resultados,
                'usuario_id' => $usuarioId,
            ]);

            $this->guardarDetalle($corrida, $productos, $a['detalle'] ?? ['ventas' => [], 'compras' => [], 'dias' => []]);

            return $corrida;
        });
    }

    private function guardarDetalle(SimCorrida $corrida, array $productos, array $detalle): void
    {
        $hoy = Carbon::today();
        $fecha = fn (int $dia) => $hoy->copy()->addDays($dia)->toDateString();   // día 1 = mañana
        $id = $corrida->id;

        $dias = array_map(fn ($d) => [
            'corrida_id' => $id, 'dia' => $d['dia'], 'fecha' => $fecha($d['dia']), 'vivo' => $d['vivo'] ? 1 : 0,
            'multiplicador' => $d['multiplicador'], 'demanda' => $d['demanda'], 'vendidas' => $d['vendidas'], 'perdidas' => $d['perdidas'],
            'ingreso' => $d['ingreso'], 'costo' => $d['costo'], 'valor_inventario' => $d['valor_inventario'],
        ], $detalle['dias']);

        $ventas = array_map(fn ($v) => [
            'corrida_id' => $id, 'dia' => $v['dia'], 'fecha' => $fecha($v['dia']),
            'producto_id' => $productos[$v['idx']]['id'], 'producto' => $productos[$v['idx']]['nombre'],
            'demanda' => $v['demanda'], 'vendidas' => $v['vendidas'], 'perdidas' => $v['perdidas'], 'qr_vencidas' => $v['qr_vencidas'],
            'stock_final' => $v['stock_final'], 'ingreso' => $v['ingreso'], 'costo' => $v['costo'],
        ], $detalle['ventas']);

        $compras = array_map(fn ($c) => [
            'corrida_id' => $id, 'producto_id' => $productos[$c['idx']]['id'], 'producto' => $productos[$c['idx']]['nombre'],
            'dia_pedido' => $c['dia_pedido'], 'fecha_pedido' => $fecha($c['dia_pedido']),
            'dia_llegada' => $c['dia_llegada'], 'fecha_llegada' => $fecha($c['dia_llegada']),
            'cantidad' => $c['cantidad'], 'costo_total' => round($c['cantidad'] * $productos[$c['idx']]['costo'], 2),
        ], $detalle['compras']);

        foreach (['sim_dias' => $dias, 'sim_ventas' => $ventas, 'sim_compras' => $compras] as $tabla => $filas) {
            foreach (array_chunk($filas, 500) as $lote) {
                DB::table($tabla)->insert($lote);
            }
        }
    }

    /** Borra UNA simulación y sus datos ficticios. */
    public function eliminar(SimCorrida $corrida): void
    {
        DB::transaction(function () use ($corrida) {
            $this->borrarDetalle([$corrida->id]);
            $corrida->delete();
        });
    }

    /**
     * Deshace TODA la simulación: borra todas las corridas y sus ventas, compras y días ficticios.
     * Solo toca tablas sim_*; las ventas, el inventario y las finanzas reales no se modifican.
     *
     * @return int cantidad de simulaciones eliminadas
     */
    public function deshacerTodo(): int
    {
        return DB::transaction(function () {
            $ids = SimCorrida::pluck('id')->all();
            foreach (array_chunk($ids, 500) as $lote) {
                $this->borrarDetalle($lote);
            }
            SimCorrida::query()->delete();

            return count($ids);
        });
    }

    private function borrarDetalle(array $ids): void
    {
        DB::table('sim_compras')->whereIn('corrida_id', $ids)->delete();
        DB::table('sim_ventas')->whereIn('corrida_id', $ids)->delete();
        DB::table('sim_dias')->whereIn('corrida_id', $ids)->delete();
    }
}
