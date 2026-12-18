<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Orden;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MisPedidosController extends Controller
{
    public function index(Request $request)
    {
        $ajuste = Ajuste::first();

        $filtros = $request->validate([
            'numero' => 'nullable|string|max:20',
            'comprobante' => 'nullable|string|max:100',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
            'estado' => 'nullable|in:pendiente,proceso,enviado,entregado,cancelado',
        ], ['hasta.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.']);

        // Solo las órdenes del cliente que inició sesión
        $consulta = Orden::with(['detalles.producto.imagenes', 'recibo'])->where('usuario_id', Auth::id());

        if (filled($filtros['numero'] ?? null) && ctype_digit(ltrim(trim($filtros['numero']), '#'))) {
            $consulta->where('id', (int) ltrim(trim($filtros['numero']), '#'));
        }
        // Buscar por número de comprobante / referencia del pago (solo entre los pedidos de este cliente)
        if (filled($filtros['comprobante'] ?? null)) {
            $texto = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($filtros['comprobante']));
            $consulta->where('transaccion_id', 'like', '%' . $texto . '%');
        }
        if (filled($filtros['desde'] ?? null)) {
            $consulta->whereDate('created_at', '>=', $filtros['desde']);
        }
        if (filled($filtros['hasta'] ?? null)) {
            $consulta->whereDate('created_at', '<=', $filtros['hasta']);
        }

        match ($filtros['estado'] ?? null) {
            'pendiente' => $consulta->where('estado_pago', Orden::PAGO_PENDIENTE),
            'proceso' => $consulta->where('estado_pago', Orden::PAGO_COMPLETADO)->where('estado_orden', 'Procesando'),
            'enviado' => $consulta->where('estado_pago', Orden::PAGO_COMPLETADO)->where('estado_orden', 'Enviada'),
            'entregado' => $consulta->where('estado_pago', Orden::PAGO_COMPLETADO)->where('estado_orden', 'Entregada'),
            'cancelado' => $consulta->where(fn ($q) => $q->where('estado_orden', 'Cancelada')->orWhere('estado_pago', Orden::PAGO_RECHAZADO)),
            default => null,
        };

        $ordenes = $consulta->latest('id')->paginate(10)->withQueryString();

        return view('web.mis_pedidos', compact('ajuste', 'ordenes', 'filtros'));
    }
}
