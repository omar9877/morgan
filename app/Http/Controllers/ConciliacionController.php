<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Orden;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Conciliación de pagos: encuentra pagos pendientes, duplicados, rechazados o con diferencias de importe
 * y ventas que no quedaron completas en finanzas o sin recibo.
 */
class ConciliacionController extends Controller
{
    public function index(Request $request)
    {
        try {
            $desde = $request->filled('desde') ? Carbon::parse($request->desde)->startOfDay() : now()->subDays(30)->startOfDay();
            $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta)->endOfDay() : now()->endOfDay();
        } catch (\Throwable $e) {
            $desde = now()->subDays(30)->startOfDay();
            $hasta = now()->endOfDay();
        }

        $periodo = fn ($q) => $q->whereBetween('created_at', [$desde, $hasta]);

        // 1) Pagos que aún nadie verificó (los más antiguos primero)
        $pendientes = Orden::with(['usuario' => fn ($q) => $q->withTrashed()])
            ->where('estado_pago', Orden::PAGO_PENDIENTE)->orderBy('created_at')->limit(50)->get();

        // 2) El cliente declaró un importe distinto al total del pedido
        $diferencias = Orden::with(['usuario' => fn ($q) => $q->withTrashed()])
            ->where($periodo)
            ->whereNotNull('monto_pagado')
            ->whereRaw('ABS(monto_pagado - COALESCE(total_base, total)) > 0.01')
            ->whereNotIn('estado_orden', ['Cancelada'])
            ->latest('id')->limit(50)->get();

        // 3) La misma referencia usada en más de un pedido (aunque sea con otro método de pago)
        $repetidas = DB::table('ordens')
            ->select('transaccion_id', DB::raw('COUNT(*) as veces'), DB::raw('GROUP_CONCAT(id) as pedidos'))
            ->whereNotNull('transaccion_id')->where('transaccion_id', '!=', '')
            ->where('created_at', '>=', now()->subDays(180))
            ->groupBy('transaccion_id')->havingRaw('COUNT(*) > 1')->limit(30)->get();

        // 4) Pagos rechazados o vencidos del período
        $rechazados = Orden::with(['usuario' => fn ($q) => $q->withTrashed()])
            ->where($periodo)->where('estado_pago', Orden::PAGO_RECHAZADO)->latest('id')->limit(50)->get();

        // 5) Ventas pagadas sin su ingreso en finanzas
        $sinIngreso = Orden::vendidas()->where($periodo)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('movimientos_financieros')
                    ->whereColumn('movimientos_financieros.origen_id', 'ordens.id')
                    ->where('movimientos_financieros.origen_tipo', 'orden')
                    ->where('movimientos_financieros.tipo', 'ingreso')
                    ->whereNull('movimientos_financieros.anulado_at');
            })->latest('id')->limit(50)->get();

        // 6) Ventas pagadas sin recibo
        $sinRecibo = Orden::vendidas()->where($periodo)->whereDoesntHave('recibo')->latest('id')->limit(50)->get();

        return view('admin.conciliacion.index', [
            'ajuste' => Ajuste::first(),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'pendientes' => $pendientes,
            'diferencias' => $diferencias,
            'repetidas' => $repetidas,
            'rechazados' => $rechazados,
            'sinIngreso' => $sinIngreso,
            'sinRecibo' => $sinRecibo,
        ]);
    }
}
