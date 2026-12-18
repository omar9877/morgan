<?php

namespace App\Http\Controllers;

use App\Support\ImagenOptimizada;
use App\Models\Orden;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * El cliente adjunta (o reemplaza) el comprobante de un pedido pendiente.
 * Subir una captura NO confirma el pago: solo el personal puede aprobarlo o rechazarlo.
 */
class ComprobantePagoController extends Controller
{
    public function store(Request $request, $id)
    {
        $orden = Orden::where('usuario_id', Auth::id())->findOrFail($id);

        if (! $orden->pagoPendiente()) {
            return back()->with('mensaje', 'Este pedido ya no está pendiente de verificación.')->with('icono', 'error');
        }

        $datos = $request->validate([
            'comprobante' => ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, false, true),
            'fecha_pago' => 'required|date|before_or_equal:today|after_or_equal:' . now()->subDays(30)->toDateString(),
            'monto_pagado' => 'required|numeric|gt:0|max:99999999',
        ], [
            'comprobante.required' => 'Adjunta la imagen de tu comprobante.',
            'comprobante.mimes' => 'El comprobante debe ser una imagen (JPG, PNG, WEBP, GIF, BMP, AVIF...).',
            'comprobante.max' => 'La imagen pesa demasiado (máximo 60 MB).',
            'fecha_pago.required' => 'Indica la fecha en que hiciste el pago.',
            'fecha_pago.before_or_equal' => 'La fecha del pago no puede ser futura.',
            'fecha_pago.after_or_equal' => 'La fecha del pago es demasiado antigua (máximo 30 días).',
            'monto_pagado.required' => 'Escribe el importe que pagaste.',
        ]);

        $anterior = $orden->comprobante;
        $ruta = ImagenOptimizada::guardar($request->file('comprobante'), 'comprobantes', 1600);

        $orden->update([
            'comprobante' => $ruta,
            'fecha_pago' => $datos['fecha_pago'],
            'monto_pagado' => round((float) $datos['monto_pagado'], 2),
            'comprobante_subido_at' => now(),
        ]);

        if ($anterior) {
            Storage::disk('public')->delete($anterior);
        }

        return redirect()->route('web.pedidos.show', $orden->id)
            ->with('mensaje', 'Recibimos tu comprobante. Lo revisaremos; tu pago se confirma cuando el equipo lo verifique.')
            ->with('icono', 'success');
    }
}
