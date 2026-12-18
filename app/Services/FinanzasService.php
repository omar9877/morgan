<?php

namespace App\Services;

use App\Models\CategoriaFinanciera;
use App\Models\Compra;
use App\Models\Cuenta;
use App\Models\Devolucion;
use App\Models\MovimientoFinanciero;
use App\Models\Orden;
use Illuminate\Support\Facades\Auth;

/**
 * Crea los movimientos de dinero que generan los otros módulos.
 * Son idempotentes: un mismo origen nunca registra dos veces el mismo movimiento.
 */
class FinanzasService
{
    public function registrarVenta(Orden $orden): MovimientoFinanciero
    {
        $cuenta = Cuenta::paraTipo(Orden::tipoCuentaPorMetodo((string) $orden->metodo_pago));

        return MovimientoFinanciero::firstOrCreate(
            ['origen_tipo' => 'orden', 'origen_id' => $orden->id, 'tipo' => 'ingreso'],
            [
                'fecha' => ($orden->pagado_at ?? now())->toDateString(),
                'cuenta_id' => $cuenta->id,
                'categoria_financiera_id' => CategoriaFinanciera::delGrupo('venta')->id,
                'concepto' => 'Venta - pedido #' . $orden->id,
                'monto' => $orden->totalBase(),
                'metodo_pago' => $orden->metodo_pago,
                'usuario_id' => Auth::id(),
            ]
        );
    }

    public function registrarCompra(Compra $compra): MovimientoFinanciero
    {
        return MovimientoFinanciero::firstOrCreate(
            ['origen_tipo' => 'compra', 'origen_id' => $compra->id, 'tipo' => 'egreso'],
            [
                'fecha' => $compra->fecha->toDateString(),
                'cuenta_id' => $compra->cuenta_id,
                'categoria_financiera_id' => CategoriaFinanciera::delGrupo('compra')->id,
                'concepto' => 'Compra #' . $compra->id . ' - ' . $compra->proveedor->nombre,
                'monto' => $compra->total,
                'usuario_id' => Auth::id(),
            ]
        );
    }

    public function registrarDevolucion(Devolucion $devolucion): ?MovimientoFinanciero
    {
        if ((float) $devolucion->monto_reembolsado <= 0 || ! $devolucion->cuenta_id) {
            return null;
        }

        return MovimientoFinanciero::firstOrCreate(
            ['origen_tipo' => 'devolucion', 'origen_id' => $devolucion->id, 'tipo' => 'egreso'],
            [
                'fecha' => $devolucion->fecha->toDateString(),
                'cuenta_id' => $devolucion->cuenta_id,
                'categoria_financiera_id' => CategoriaFinanciera::delGrupo('devolucion')->id,
                'concepto' => 'Reembolso - pedido #' . $devolucion->orden_id,
                'monto' => $devolucion->monto_reembolsado,
                'usuario_id' => Auth::id(),
            ]
        );
    }

    /** Saldo total de todas las cuentas activas. */
    public function saldoTotal(): float
    {
        return round(Cuenta::where('activa', true)->get()->sum(fn (Cuenta $c) => $c->saldo()), 2);
    }
}
