<?php

namespace App\Services;

use App\Models\Devolucion;
use App\Models\DevolucionDetalle;
use App\Models\MovimientoInventario;
use App\Models\Orden;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Devolución de productos de una venta pagada: el producto vuelve al inventario
 * (o se registra como pérdida si está dañado) y el reembolso sale de una cuenta.
 */
class DevolucionService
{
    public function __construct(
        private InventarioService $inventario,
        private FinanzasService $finanzas,
        private MetricasService $metricas,
        private AlertaService $alertas,
    ) {
    }

    /** Unidades que todavía se pueden devolver de cada línea del pedido: [detalle_id => cantidad]. */
    public function pendientesDeDevolver(Orden $orden): array
    {
        $devueltas = DevolucionDetalle::whereIn('detalle_orden_id', $orden->detalles()->pluck('id'))
            ->select('detalle_orden_id', DB::raw('SUM(cantidad) as total'))
            ->groupBy('detalle_orden_id')
            ->pluck('total', 'detalle_orden_id');

        $resultado = [];
        foreach ($orden->detalles as $detalle) {
            $resultado[$detalle->id] = max(0, $detalle->cantidad - (int) ($devueltas[$detalle->id] ?? 0));
        }

        return $resultado;
    }

    /**
     * @param array $datos motivo, fecha, cuenta_id, monto_reembolsado (opcional), notas,
     *                     items[detalle_id => ['cantidad' => n, 'vuelve' => 0|1]]
     */
    public function registrar(Orden $orden, array $datos): Devolucion
    {
        $devolucion = DB::transaction(function () use ($orden, $datos) {
            $orden = Orden::with('detalles')->lockForUpdate()->findOrFail($orden->id);

            if ($orden->estado_pago !== Orden::PAGO_COMPLETADO) {
                throw new \DomainException('Solo se pueden devolver productos de un pedido pagado.');
            }

            $pendientes = $this->pendientesDeDevolver($orden);
            $lineas = [];
            $maximo = 0;

            foreach ($datos['items'] as $detalleId => $item) {
                $cantidad = (int) ($item['cantidad'] ?? 0);
                if ($cantidad <= 0) {
                    continue;
                }

                $detalle = $orden->detalles->firstWhere('id', (int) $detalleId);
                if (! $detalle || $cantidad > ($pendientes[$detalle->id] ?? 0)) {
                    throw new \DomainException('Una cantidad a devolver supera lo que se vendió o ya se devolvió.');
                }

                $lineas[] = [$detalle, $cantidad, ! empty($item['vuelve'])];
                $maximo += (float) $detalle->precio * $cantidad;
            }

            if (empty($lineas)) {
                throw new \DomainException('Indica al menos un producto a devolver.');
            }

            $reembolso = isset($datos['monto_reembolsado']) && $datos['monto_reembolsado'] !== ''
                ? round((float) $datos['monto_reembolsado'], 2)
                : round($maximo, 2);

            if ($reembolso > round($maximo, 2) + 0.009) {
                throw new \DomainException('El reembolso no puede superar el valor de lo devuelto (' . number_format($maximo, 2, '.', '') . ').');
            }

            $devolucion = Devolucion::create([
                'orden_id' => $orden->id,
                'fecha' => $datos['fecha'],
                'motivo' => $datos['motivo'],
                'monto_reembolsado' => $reembolso,
                'cuenta_id' => $reembolso > 0 ? ($datos['cuenta_id'] ?? null) : null,
                'notas' => $datos['notas'] ?? null,
                'usuario_id' => Auth::id(),
            ]);

            usort($lineas, fn ($a, $b) => $a[0]->producto_id <=> $b[0]->producto_id);

            foreach ($lineas as [$detalle, $cantidad, $vuelve]) {
                DevolucionDetalle::create([
                    'devolucion_id' => $devolucion->id,
                    'detalle_orden_id' => $detalle->id,
                    'producto_id' => $detalle->producto_id,
                    'cantidad' => $cantidad,
                    'precio' => $detalle->precio,
                    'costo' => $detalle->costo,
                    'vuelve_al_inventario' => $vuelve,
                ]);

                $opciones = [
                    'costo' => $detalle->costo,
                    'origen_tipo' => 'devolucion',
                    'origen_id' => $devolucion->id,
                    'motivo' => "Devolución del pedido #{$orden->id}: {$datos['motivo']}",
                    'unidades' => $cantidad,
                ];

                if ($vuelve) {
                    $this->inventario->mover($detalle->producto_id, MovimientoInventario::DEVOLUCION_CLIENTE, $cantidad, $opciones);
                } else {
                    // Dañado: no vuelve al stock, queda como pérdida valorizada a costo
                    $this->inventario->mover($detalle->producto_id, MovimientoInventario::MERMA_DEVOLUCION, 0, $opciones);
                }
            }

            $this->finanzas->registrarDevolucion($devolucion);

            // Si ya se devolvió todo, el pedido queda como "Devuelta"
            if (array_sum($this->pendientesDeDevolver($orden)) === 0) {
                $orden->update(['estado_orden' => Orden::ESTADO_DEVUELTA]);
            }

            return $devolucion;
        });

        $this->metricas->recalcular();

        return $devolucion;
    }
}
