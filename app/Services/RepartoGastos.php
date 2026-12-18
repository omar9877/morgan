<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\GastoPeriodo;
use App\Models\Periodo;
use App\Models\Producto;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reparte los gastos de un período entre sus compras, proporcional al valor de compra:
 *
 *   factor_viaje   = gastos_viaje / total_compra
 *   factor_fijo    = gastos_fijos / total_compra
 *   costo con gastos = costo_compra x (1 + factor_viaje + factor_fijo)
 *
 * Cómo encaja con el resto del sistema:
 *  - El costo de compra de cada producto sigue siendo el costo promedio de CompraService (lo realmente pagado).
 *  - Cada producto guarda en `factor_gastos` el factor del último período en que se compró, y
 *    Producto::costo_total lo aplica. Como ventas, inventario y reportes leen costo_total, todo queda consistente.
 *  - El precio de venta NO cambia solo: se actualiza al marcar "recalcular precios" al comprar, o con el
 *    botón "Actualizar precios de venta" del período (queda en el historial de precios).
 *
 * Toda operación va en una transacción y con el período bloqueado, y recalcula TODO el período
 * (los factores dependen del total).
 */
class RepartoGastos
{
    /** Si el costo de compra cambia más de este % respecto al costo actual, se pide confirmación. */
    public const VARIACION_MAXIMA = 0.30;

    /** Días de un período cuando se crea solo al registrar una compra. */
    public const DIAS_PERIODO = 30;

    /* ------------------------------------------------------------------
     |  Cálculo puro (sin base de datos)
     | ------------------------------------------------------------------ */

    /**
     * @return array{factor_viaje: float, factor_fijo: float}
     *
     * @throws \DomainException si el total de compra no es mayor que cero
     */
    public static function factores(float $totalCompra, float $gastosViaje, float $gastosFijos): array
    {
        if ($totalCompra <= 0) {
            throw new \DomainException('No hay compras en el período.');
        }

        return [
            'factor_viaje' => $gastosViaje / $totalCompra,
            'factor_fijo' => $gastosFijos / $totalCompra,
        ];
    }

    /** Costo de una compra con los gastos del período. Se redondea solo al final (4 decimales). */
    public static function costoConGastos(float $costoCompra, float $factorViaje, float $factorFijo): float
    {
        return round($costoCompra * (1 + $factorViaje + $factorFijo), 4);
    }

    /**
     * Cálculo completo de un período.
     *
     * @param  array<int, array{unidades: int|float, costo_compra: int|float}>  $lineas
     * @return array{total_compra: float, factor_viaje: float, factor_fijo: float, costos: array<int, float>}
     */
    public static function calcular(array $lineas, float $gastosViaje, float $gastosFijos): array
    {
        $total = 0.0;

        foreach ($lineas as $linea) {
            $total += $linea['unidades'] * $linea['costo_compra'];
        }

        $f = self::factores($total, $gastosViaje, $gastosFijos);

        $costos = [];
        foreach ($lineas as $clave => $linea) {
            $costos[$clave] = self::costoConGastos($linea['costo_compra'], $f['factor_viaje'], $f['factor_fijo']);
        }

        return ['total_compra' => round($total, 4)] + $f + ['costos' => $costos];
    }

    /* ------------------------------------------------------------------
     |  Usadas por CompraService (dentro de su transacción)
     | ------------------------------------------------------------------ */

    /**
     * Período al que pertenece una compra según su fecha. Si no hay ninguno, crea uno abierto
     * (sin gastos todavía). Un período cerrado no admite compras nuevas.
     *
     * @throws \DomainException
     */
    public function periodoParaFecha($fecha): Periodo
    {
        $fecha = Carbon::parse($fecha)->startOfDay();

        $periodo = Periodo::lockForUpdate()
            ->whereDate('fecha_inicio', '<=', $fecha)
            ->whereDate('fecha_fin', '>=', $fecha)
            ->first();

        if ($periodo) {
            if ($periodo->estaCerrado()) {
                throw new \DomainException(sprintf(
                    'El período «%s» (%s – %s) está cerrado: no admite compras nuevas. Usa una fecha de un período abierto.',
                    $periodo->nombre,
                    $periodo->fecha_inicio->format('d/m/Y'),
                    $periodo->fecha_fin->format('d/m/Y')
                ));
            }

            return $periodo;
        }

        // Sin período para esa fecha: se abre uno de 30 días, sin pasarse del siguiente período
        $inicio = $fecha->copy();
        $fin = $fecha->copy()->addDays(self::DIAS_PERIODO - 1);

        $siguiente = Periodo::whereDate('fecha_inicio', '>', $fecha)->orderBy('fecha_inicio')->first();
        if ($siguiente && $fin->gte($siguiente->fecha_inicio)) {
            $fin = $siguiente->fecha_inicio->copy()->subDay();
        }

        return Periodo::create([
            'nombre' => 'Período ' . $inicio->format('d/m/Y'),
            'fecha_inicio' => $inicio->toDateString(),
            'fecha_fin' => $fin->toDateString(),
            'estado' => Periodo::ABIERTO,
        ]);
    }

    /**
     * Detecta errores de digitación (ej. 4 en vez de 40): compara el costo de cada ítem con el costo de compra
     * actual del producto.
     *
     * @param  Collection<int, array>  $items  producto_id, costo_unitario
     *
     * @throws \DomainException
     */
    public function validarVariaciones(Collection $items): void
    {
        $productos = Producto::withTrashed()->whereIn('id', $items->pluck('producto_id'))->get()->keyBy('id');
        $avisos = [];

        foreach ($items as $item) {
            $producto = $productos->get((int) $item['producto_id']);
            $referencia = $producto ? (float) $producto->precio_compra : 0.0;
            $costo = (float) $item['costo_unitario'];

            if ($referencia <= 0) {
                continue;
            }

            $variacion = abs($costo - $referencia) / $referencia;

            if ($variacion > self::VARIACION_MAXIMA) {
                $avisos[] = sprintf(
                    '%s: %s → %s (%s%%)',
                    $producto->nombre,
                    number_format($referencia, 2, '.', ''),
                    number_format($costo, 2, '.', ''),
                    number_format($variacion * 100, 0, '.', '')
                );
            }
        }

        if ($avisos !== []) {
            throw new \DomainException(
                'El costo cambió más de 30% respecto al actual en: ' . implode('; ', $avisos)
                . '. Si es correcto, marca «Confirmo los costos» y vuelve a registrar.'
            );
        }
    }

    /**
     * Recalcula los totales y factores del período con sus compras y gastos actuales,
     * y actualiza el factor de gastos de los productos comprados en él.
     */
    public function recalcular(Periodo $periodo): void
    {
        $total = (float) DB::table('compra_detalles')
            ->join('compras', 'compras.id', '=', 'compra_detalles.compra_id')
            ->where('compras.periodo_id', $periodo->id)
            ->sum(DB::raw('compra_detalles.cantidad * compra_detalles.costo_unitario'));

        $viaje = round((float) $periodo->gastos()->where('tipo', GastoPeriodo::VIAJE)->sum('monto'), 2);
        $fijos = round((float) $periodo->gastos()->where('tipo', GastoPeriodo::FIJO)->sum('monto'), 2);

        // Sin compras no hay nada que repartir: los gastos quedan guardados y los factores en 0
        $f = $total > 0 ? self::factores($total, $viaje, $fijos) : ['factor_viaje' => 0.0, 'factor_fijo' => 0.0];

        $periodo->update([
            'total_compra' => round($total, 4),
            'gastos_viaje' => $viaje,
            'gastos_fijos' => $fijos,
            'factor_viaje' => round($f['factor_viaje'], 8),
            'factor_fijo' => round($f['factor_fijo'], 8),
        ]);

        foreach ($this->productosDelPeriodo($periodo) as $producto) {
            $producto->sincronizarFactorGastos();
        }
    }

    /** Productos (incluso eliminados) que se compraron en el período. */
    public function productosDelPeriodo(Periodo $periodo): Collection
    {
        $ids = DB::table('compra_detalles')
            ->join('compras', 'compras.id', '=', 'compra_detalles.compra_id')
            ->where('compras.periodo_id', $periodo->id)
            ->distinct()
            ->pluck('compra_detalles.producto_id');

        return Producto::withTrashed()->with('costos')->whereIn('id', $ids)->orderBy('nombre')->get();
    }

    /**
     * Actualiza el precio de venta de los productos del período con su costo actual.
     * Devuelve cuántos precios cambiaron. Queda en el historial de precios con el motivo indicado.
     */
    public function aplicarPrecios(int $periodoId, ?string $motivo = null): int
    {
        $periodo = Periodo::findOrFail($periodoId);
        $ajuste = Ajuste::first();
        $cambiados = 0;

        DB::transaction(function () use ($periodo, $ajuste, $motivo, &$cambiados) {
            Producto::$motivoHistorial = $motivo ?? "Gastos repartidos del período {$periodo->nombre}";

            try {
                foreach ($this->productosDelPeriodo($periodo) as $producto) {
                    $antes = round((float) $producto->precio_venta, 2);
                    $producto->recalcularPrecio($ajuste);

                    if (round((float) $producto->precio_venta, 2) !== $antes) {
                        $cambiados++;
                    }
                }
            } finally {
                Producto::$motivoHistorial = null;
            }
        });

        return $cambiados;
    }

    /* ------------------------------------------------------------------
     |  Operaciones de la pantalla de períodos
     | ------------------------------------------------------------------ */

    public function crearPeriodo(string $nombre, string $inicio, string $fin): Periodo
    {
        return DB::transaction(function () use ($nombre, $inicio, $fin) {
            // Dos períodos no pueden cruzarse: una compra caería en dos repartos distintos
            $cruza = Periodo::whereDate('fecha_inicio', '<=', $fin)->whereDate('fecha_fin', '>=', $inicio)->lockForUpdate()->exists();

            if ($cruza) {
                throw new \DomainException('Las fechas se cruzan con otro período ya registrado.');
            }

            return Periodo::create([
                'nombre' => $nombre,
                'fecha_inicio' => $inicio,
                'fecha_fin' => $fin,
                'estado' => Periodo::ABIERTO,
            ]);
        });
    }

    public function agregarGasto(int $periodoId, string $tipo, string $concepto, float $monto): void
    {
        DB::transaction(function () use ($periodoId, $tipo, $concepto, $monto) {
            $periodo = $this->bloquearAbierto($periodoId);

            $periodo->gastos()->create(['tipo' => $tipo, 'concepto' => $concepto, 'monto' => round($monto, 2)]);

            $this->recalcular($periodo);
        });
    }

    public function quitarGasto(int $gastoId): void
    {
        DB::transaction(function () use ($gastoId) {
            $gasto = GastoPeriodo::findOrFail($gastoId);
            $periodo = $this->bloquearAbierto($gasto->periodo_id);

            $gasto->delete();

            $this->recalcular($periodo);
        });
    }

    /** Cierra el período: sus factores quedan fijos y ya no se editan sus gastos ni se le agregan compras. */
    public function cerrar(int $periodoId): void
    {
        DB::transaction(function () use ($periodoId) {
            $periodo = $this->bloquearAbierto($periodoId);

            if (! $periodo->compras()->exists()) {
                throw new \DomainException('No se puede cerrar: el período no tiene compras.');
            }

            $this->recalcular($periodo);

            $periodo->update(['estado' => Periodo::CERRADO, 'cerrado_at' => now()]);
        });
    }

    /** Elimina un período ABIERTO y sin compras. */
    public function eliminar(int $periodoId): void
    {
        DB::transaction(function () use ($periodoId) {
            $periodo = $this->bloquearAbierto($periodoId);

            if ($periodo->compras()->exists()) {
                throw new \DomainException('No se puede eliminar: el período tiene compras registradas.');
            }

            $periodo->delete(); // sus gastos se borran en cascada
        });
    }

    /** @throws \DomainException si el período está cerrado */
    private function bloquearAbierto(int $periodoId): Periodo
    {
        $periodo = Periodo::lockForUpdate()->findOrFail($periodoId);

        if ($periodo->estaCerrado()) {
            throw new \DomainException('El período está cerrado: ya no se pueden modificar sus gastos.');
        }

        return $periodo;
    }
}
