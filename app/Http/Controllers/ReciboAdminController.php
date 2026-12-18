<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\EnvioRecibo;
use App\Models\Recibo;
use App\Services\EnvioReciboService;
use App\Services\ReciboService;
use Illuminate\Http\Request;

/** Recibos desde el panel: buscar, reimprimir y reenviar. */
class ReciboAdminController extends Controller
{
    public function __construct(private ReciboService $recibos, private EnvioReciboService $envios)
    {
    }

    public function index(Request $request)
    {
        $buscar = trim((string) $request->get('buscar'));
        $canalEstado = $request->get('envio');

        $consulta = Recibo::with(['orden', 'usuario', 'envios']);

        if ($buscar !== '') {
            $consulta->where(function ($q) use ($buscar) {
                $q->where('numero', 'like', "%{$buscar}%")
                    ->orWhere('transaccion_id', 'like', "%{$buscar}%")
                    ->orWhereHas('usuario', fn ($u) => $u->withTrashed()->where(fn ($w) => $w->where('name', 'like', "%{$buscar}%")->orWhere('email', 'like', "%{$buscar}%")));

                if (ctype_digit(ltrim($buscar, '#'))) {
                    $q->orWhere('orden_id', (int) ltrim($buscar, '#'));
                }
            });
        }
        if ($request->filled('desde')) {
            $consulta->whereDate('emitido_at', '>=', $request->desde);
        }
        if ($request->filled('hasta')) {
            $consulta->whereDate('emitido_at', '<=', $request->hasta);
        }
        if (in_array($canalEstado, [EnvioRecibo::FALLIDO, EnvioRecibo::NO_CONFIGURADO], true)) {
            $consulta->whereHas('envios', fn ($q) => $q->where('estado', $canalEstado));
        }

        return view('admin.recibos.index', [
            'ajuste' => Ajuste::first(),
            'recibos' => $consulta->latest('emitido_at')->latest('id')->paginate(15)->withQueryString(),
            'buscar' => $buscar,
            'canalEstado' => $canalEstado,
            'pdfDisponible' => $this->recibos->pdfDisponible(),
            'correoListo' => $this->envios->correoConfigurado(),
            'whatsappListo' => $this->envios->whatsappConfigurado(),
        ]);
    }

    public function ver(Request $request, $id)
    {
        $recibo = Recibo::findOrFail($id);
        $formato = ReciboService::formatoValido($request->query('formato'));

        return response($this->recibos->html($recibo, 'pantalla', [
            'urlPdf' => route('admin.recibos.pdf', ['id' => $recibo->id, 'formato' => $formato]),
            'urlVolver' => route('admin.recibos.index'),
        ], $formato));
    }

    public function imprimir(Request $request, $id)
    {
        $formato = ReciboService::formatoValido($request->query('formato'));

        return response($this->recibos->html(Recibo::findOrFail($id), 'imprimir', [
            'urlVolver' => route('admin.recibos.index'),
            'urlPdf' => route('admin.recibos.pdf', ['id' => $id, 'formato' => $formato]),
        ], $formato));
    }

    public function pdf(Request $request, $id)
    {
        $recibo = Recibo::findOrFail($id);
        $formato = ReciboService::formatoValido($request->query('formato'));
        $pdf = $this->recibos->pdfGuardado($recibo, $formato);

        if ($pdf === null) {
            return redirect()->route('admin.recibos.imprimir', ['id' => $recibo->id, 'formato' => $formato])
                ->with('mensaje', 'Falta instalar dompdf para generar el PDF directo: usa "Guardar como PDF" al imprimir.')->with('icono', 'info');
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . ($formato === 'carta' ? '' : $formato . '-') . $recibo->nombreArchivo() . '"',
        ]);
    }

    /** Reenvía el recibo al cliente por el canal elegido (el resultado real queda en la lista). */
    public function reenviar(Request $request, $id)
    {
        $request->validate(['canal' => 'required|in:correo,whatsapp']);
        $recibo = Recibo::with('usuario')->findOrFail($id);

        // Sin la API de Meta, "WhatsApp" abre el chat con el cliente con el recibo ya escrito (solo hay que pulsar enviar)
        if ($request->canal === 'whatsapp' && ! $this->envios->whatsappConfigurado()) {
            $chat = $this->envios->enlaceChatCliente($recibo);

            return $chat
                ? redirect()->away($chat)
                : back()->with('mensaje', 'El cliente no tiene un número de WhatsApp válido registrado.')->with('icono', 'warning');
        }

        $envio = $request->canal === 'correo' ? $this->envios->correo($recibo) : $this->envios->whatsapp($recibo);

        $texto = match ($envio->estado) {
            EnvioRecibo::ENVIADO => 'Recibo enviado por ' . $request->canal . ' a ' . $envio->destino . '.',
            EnvioRecibo::NO_CONFIGURADO => 'No se envió: ' . $envio->error,
            default => 'No se pudo enviar: ' . ($envio->error ?: 'error desconocido'),
        };

        return back()->with('mensaje', $texto)->with('icono', $envio->estado === EnvioRecibo::ENVIADO ? 'success' : 'warning');
    }

    /** Vuelve a generar el PDF guardado (por si se actualizó la plantilla). El contenido del recibo no cambia. */
    public function regenerarPdf($id)
    {
        $recibo = Recibo::findOrFail($id);
        $ok = $this->recibos->guardarPdf($recibo) !== null;

        return back()->with('mensaje', $ok ? 'PDF regenerado.' : 'No se pudo generar el PDF (¿está instalado dompdf?).')->with('icono', $ok ? 'success' : 'error');
    }
}
