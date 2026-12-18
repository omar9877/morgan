<?php

namespace App\Services;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ÚNICO lugar donde cambia el stock. Cada cambio queda registrado como movimiento
 * (quién, cuándo, cuánto, por qué) y el stock nunca puede quedar negativo.
 */
class InventarioService
{
    /**
     * @param int|Producto $producto
     * @param int          $cantidad  con signo: positivo entra, negativo sale
     * @param array        $opciones  costo, motivo, origen_tipo, origen_id, usuario_id, unidades
     */
    public function mover($producto, string $tipo, int $cantidad, array $opciones = []): MovimientoInventario
    {
        $id = $producto instanceof Producto ? $producto->id : (int) $producto;

        $movimiento = DB::transaction(function () use ($id, $tipo, $cantidad, $opciones) {
            // Se bloquea la fila: dos compradores no pueden llevarse la misma última unidad
            $p = Producto::withTrashed()->with('costos')->lockForUpdate()->findOrFail($id);

            $antes = (int) $p->stock;
            $despues = $antes + $cantidad;

            if ($despues < 0) {
                throw new \DomainException("Stock insuficiente para {$p->nombre}. Disponible: {$antes}.");
            }

            $p->stock = $despues;
            $p->save();

            return MovimientoInventario::create([
                'producto_id' => $p->id,
                'tipo' => $tipo,
                'cantidad' => $cantidad,
                'unidades' => $opciones['unidades'] ?? abs($cantidad),
                'stock_antes' => $antes,
                'stock_despues' => $despues,
                'costo_unitario' => $opciones['costo'] ?? $p->costo_total,
                'motivo' => $opciones['motivo'] ?? null,
                'origen_tipo' => $opciones['origen_tipo'] ?? null,
                'origen_id' => $opciones['origen_id'] ?? null,
                'usuario_id' => array_key_exists('usuario_id', $opciones) ? $opciones['usuario_id'] : Auth::id(),
            ]);
        });

        try {
            app(AlertaService::class)->evaluarProducto(Producto::withTrashed()->find($id));
        } catch (\Throwable $e) {
            Log::warning('No se pudo evaluar la alerta de stock', ['producto_id' => $id, 'error' => $e->getMessage()]);
        }

        return $movimiento;
    }

    /** Lleva el stock a un valor exacto (ajuste manual). Devuelve null si ya era ese valor. */
    public function ajustarA(Producto $producto, int $nuevoStock, string $motivo): ?MovimientoInventario
    {
        $diferencia = $nuevoStock - (int) $producto->fresh()->stock;

        if ($diferencia === 0) {
            return null;
        }

        return $this->mover($producto, MovimientoInventario::AJUSTE, $diferencia, ['motivo' => $motivo]);
    }

    /** Pérdida: producto dañado, perdido o vencido. Baja el stock y queda valorizada a costo. */
    public function registrarMerma(Producto $producto, int $unidades, string $motivo): MovimientoInventario
    {
        return $this->mover($producto, MovimientoInventario::MERMA, -abs($unidades), ['motivo' => $motivo]);
    }
}
