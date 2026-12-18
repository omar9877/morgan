<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Alerta;
use App\Models\DetalleOrden;
use App\Models\MovimientoInventario;
use App\Models\Orden;
use App\Models\Producto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Ciclo de vida de una venta: confirmar el pago, cancelar pedidos pendientes,
 * vencer los que no se pagaron y registrar ventas de mostrador.
 * Una venta solo cuenta (finanzas, estadísticas, estrellas) cuando su pago está confirmado.
 */
class VentaService
{
    public function __construct(
        private InventarioService $inventario,
        private FinanzasService $finanzas,
        private MetricasService $metricas,
        private AlertaService $alertas,
        private ReciboService $recibos,
        private AvisoService $avisos,
        private DescuentoService $descuentos,
    ) {
    }

    /** Confirma el pago de un pedido pendiente (QR). Devuelve false si ya no estaba pendiente. */
    public function confirmarPago(int $ordenId): bool
    {
        $orden = DB::transaction(function () use ($ordenId) {
            $orden = Orden::lockForUpdate()->findOrFail($ordenId);

            if (! $orden->pagoPendiente()) {
                return null;
            }

            $orden->update([
                'estado_pago' => Orden::PAGO_COMPLETADO,
                'estado_orden' => 'Procesando',
                'pagado_at' => now(),
                'verificado_por' => Auth::id(),
                'verificado_at' => now(),
            ]);

            return $orden;
        });

        if (! $orden) {
            return false;
        }

        $this->finalizarVenta($orden);

        return true;
    }

    /**
     * Efectos de una venta ya pagada: ingreso en finanzas, popularidad, alertas.
     * Si algo falla aquí la venta NO se pierde: se registra y se avisa al administrador.
     */
    public function finalizarVenta(Orden $orden): void
    {
        try {
            $this->finanzas->registrarVenta($orden);
            $this->metricas->recalcular();

            Alerta::activas()->where('tipo', 'pago_pendiente')->where('orden_id', $orden->id)->update(['resuelta_at' => now()]);

            foreach ($orden->detalles()->pluck('producto_id')->unique() as $productoId) {
                $this->alertas->evaluarProducto(Producto::withTrashed()->find($productoId));
            }

            $this->alertas->venta($orden);
        } catch (\Throwable $e) {
            Log::error('No se pudo completar el registro de la venta', ['orden_id' => $orden->id, 'error' => $e->getMessage()]);
            $this->alertas->error("Revisar finanzas del pedido #{$orden->id}", 'La venta se guardó pero no se registró por completo en finanzas o estadísticas: ' . $e->getMessage(), $orden->id);
        }

        // Recibo comercial (uno por pedido), aviso al cliente y envío por correo / WhatsApp
        try {
            $this->recibos->emitirYNotificar($orden);
        } catch (\Throwable $e) {
            Log::error('No se pudo emitir el recibo', ['orden_id' => $orden->id, 'error' => $e->getMessage()]);
            $this->alertas->error("Falta el recibo del pedido #{$orden->id}", 'La venta se registró pero el recibo no se pudo generar: ' . $e->getMessage() . ' Se reintentará con "php artisan tienda:procesar".', $orden->id);
        }
    }

    /** Rechaza o vence un pedido pendiente: se cancela y el stock reservado vuelve al inventario. */
    public function cancelarPendiente(int $ordenId, ?string $nota = null, ?int $usuarioId = null): bool
    {
        $orden = DB::transaction(function () use ($ordenId, $nota, $usuarioId) {
            $orden = Orden::with('detalles')->lockForUpdate()->findOrFail($ordenId);

            if (! $orden->pagoPendiente()) {
                return null;
            }

            foreach ($orden->detalles->sortBy('producto_id') as $detalle) {
                $this->inventario->mover($detalle->producto_id, MovimientoInventario::CANCELACION, $detalle->cantidad, [
                    'motivo' => "Pedido #{$orden->id} cancelado",
                    'origen_tipo' => 'orden',
                    'origen_id' => $orden->id,
                    'usuario_id' => $usuarioId,
                ]);
            }

            $orden->update([
                'estado_pago' => Orden::PAGO_RECHAZADO,
                'estado_orden' => 'Cancelada',
                'verificado_por' => $usuarioId,
                'verificado_at' => now(),
                'nota_admin' => $nota,
            ]);

            Alerta::activas()->where('tipo', 'pago_pendiente')->where('orden_id', $orden->id)->update(['resuelta_at' => now()]);

            // El cupón usado en este pedido vuelve a estar disponible
            $this->descuentos->liberarUso($orden);

            return $orden;
        });

        if (! $orden) {
            return false;
        }

        try {
            $vencido = $nota === Orden::NOTA_VENCIDO;
            $this->avisos->crear(
                $orden->usuario_id, 'pedido_cancelado',
                $vencido ? 'Tu pedido expiró' : 'No pudimos verificar tu pago',
                $vencido ? "El pedido #{$orden->id} venció sin pago verificado y fue cancelado." : "El pedido #{$orden->id} fue cancelado." . ($nota ? " Motivo: {$nota}" : ''),
                route('web.pedidos.show', $orden->id)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo avisar al cliente de la cancelación', ['orden_id' => $orden->id, 'error' => $e->getMessage()]);
        }

        return true;
    }

    /** Cancela los pedidos QR cuyo plazo de pago venció. Devuelve cuántos canceló. */
    public function vencerPendientes(): int
    {
        $vencidos = Orden::where('estado_pago', Orden::PAGO_PENDIENTE)
            ->whereNotNull('vence_at')
            ->where('vence_at', '<', now())
            ->pluck('id');

        $cancelados = 0;

        foreach ($vencidos as $id) {
            if ($this->cancelarPendiente($id, Orden::NOTA_VENCIDO)) {
                $this->alertas->pedidoVencido(Orden::find($id));
                $cancelados++;
            }
        }

        return $cancelados;
    }

    /**
     * Venta en mostrador (tienda física, WhatsApp, Marketplace): descuenta stock y queda
     * registrada como venta pagada, con su ingreso en finanzas.
     * Usa los precios con promoción vigente (se pueden cambiar a mano) y acepta un cupón opcional.
     *
     * @param array $datos metodo_pago (EFECTIVO|QR|TRANSFERENCIA), cliente_nombre, cupon, pais, departamento, items[] con producto_id, cantidad, precio
     */
    public function registrarMostrador(array $datos): Orden
    {
        $ajuste = Ajuste::first();

        $orden = DB::transaction(function () use ($datos, $ajuste) {
            $items = collect($datos['items'])->sortBy('producto_id')->values();
            $productos = Producto::with(['costos', 'promociones'])->whereIn('id', $items->pluck('producto_id'))->lockForUpdate()->get()->keyBy('id');

            $entradas = [];
            foreach ($items as $item) {
                $producto = $productos->get((int) $item['producto_id']);
                if (! $producto) {
                    throw new \DomainException('Un producto de la venta ya no existe.');
                }

                // Solo se toma como precio manual el que el vendedor cambió; si coincide con el del sistema, se respeta la promoción
                $manual = null;
                if (isset($item['precio']) && $item['precio'] !== '') {
                    $propuesto = round((float) $item['precio'], 2);
                    if (abs($propuesto - $producto->precioFinal()) > 0.004) {
                        $manual = $propuesto;
                    }
                }

                $entradas[] = ['producto' => $producto, 'cantidad' => (int) $item['cantidad'], 'precio_manual' => $manual];
            }

            $calculo = $this->descuentos->calcular($entradas, $datos['cupon'] ?? null);

            if (filled($datos['cupon'] ?? null) && $calculo['error']) {
                throw new \DomainException($calculo['error']);
            }

            $total = $calculo['total'];

            $orden = Orden::create([
                'usuario_id' => null,
                'cliente_nombre' => ($datos['cliente_nombre'] ?? null) ?: null,
                'total' => round($total, 2),
                'total_base' => round($total, 2),
                'divisa' => $ajuste->divisa,
                'metodo_pago' => strtoupper($datos['metodo_pago']),
                'origen' => 'mostrador',
                'estado_pago' => Orden::PAGO_COMPLETADO,
                'estado_orden' => 'Entregada',
                'transaccion_id' => 'MOS-' . Str::random(12),
                'direccion_envio' => 'Venta en mostrador',
                'pais' => $datos['pais'] ?? 'BO',
                'departamento' => $datos['departamento'] ?? 'La Paz',
                'nota_admin' => ($datos['nota'] ?? null) ?: null,
                'pagado_at' => now(),
                'verificado_por' => Auth::id(),
                'verificado_at' => now(),
                'registrado_por' => Auth::id(),
            ]);
            $orden->update(['transaccion_id' => 'MOS-' . str_pad((string) $orden->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($calculo['lineas'] as $linea) {
                $producto = $linea['producto'];

                DetalleOrden::create([
                    'orden_id' => $orden->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $linea['cantidad'],
                    'precio' => $linea['precio_final'],
                    'precio_lista' => $linea['precio_lista'],
                    'promocion_id' => $linea['promocion']?->id,
                    'costo' => $producto->costoParaVenta(),
                ]);

                $this->inventario->mover($producto->id, MovimientoInventario::VENTA, -$linea['cantidad'], [
                    'motivo' => "Venta de mostrador #{$orden->id}",
                    'origen_tipo' => 'orden',
                    'origen_id' => $orden->id,
                ]);
            }

            $this->descuentos->registrarUso($orden, $calculo, null);

            return $orden;
        });

        $this->finalizarVenta($orden);

        return $orden;
    }
}
