<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\EnvioRecibo;
use App\Models\Orden;
use App\Models\Recibo;
use App\Services\EnvioReciboService;
use App\Services\ReciboService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Recibos del cliente: buscar, ver, imprimir, descargar en PDF y recibir por correo o WhatsApp. */
class ReciboClienteController extends Controller
{
    public function __construct(private ReciboService $recibos, private EnvioReciboService $envios)
    {
    }

    public function index(Request $request)
    {
        $datos = $request->validate([
            'numero' => 'nullable|string|max:30',
            'pedido' => 'nullable|string|max:20',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
            'metodo' => 'nullable|string|max:30',
            'estado' => 'nullable|in:pagado,reembolsado',
        ], ['hasta.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.']);

        $consulta = Recibo::with(['orden', 'envios'])->where('usuario_id', Auth::id());

        if (filled($datos['numero'] ?? null)) {
            $consulta->where('numero', 'like', '%' . trim($datos['numero']) . '%');
        }
        if (filled($datos['pedido'] ?? null) && ctype_digit(ltrim(trim($datos['pedido']), '#'))) {
            $consulta->where('orden_id', (int) ltrim(trim($datos['pedido']), '#'));
        }
        if (filled($datos['desde'] ?? null)) {
            $consulta->whereDate('emitido_at', '>=', $datos['desde']);
        }
        if (filled($datos['hasta'] ?? null)) {
            $consulta->whereDate('emitido_at', '<=', $datos['hasta']);
        }
        if (filled($datos['metodo'] ?? null)) {
            $consulta->where('metodo_pago', $datos['metodo']);
        }
        if (($datos['estado'] ?? null) === 'reembolsado') {
            $consulta->whereHas('orden', fn ($q) => $q->where('estado_orden', Orden::ESTADO_DEVUELTA));
        } elseif (($datos['estado'] ?? null) === 'pagado') {
            $consulta->whereHas('orden', fn ($q) => $q->where('estado_orden', '!=', Orden::ESTADO_DEVUELTA));
        }

        return view('web.recibos.index', [
            'ajuste' => Ajuste::first(),
            'recibos' => $consulta->latest('emitido_at')->latest('id')->paginate(10)->withQueryString(),
            'metodos' => Recibo::where('usuario_id', Auth::id())->distinct()->orderBy('metodo_pago')->pluck('metodo_pago'),
            'filtros' => $datos,
            'pdfDisponible' => $this->recibos->pdfDisponible(),
            'correoListo' => $this->envios->correoConfigurado(),
            'whatsappListo' => $this->envios->whatsappConfigurado(),
        ]);
    }

    public function ver(Request $request, $id)
    {
        $recibo = $this->propio($id);
        $formato = ReciboService::formatoValido($request->query('formato'));

        return response($this->recibos->html($recibo, 'pantalla', [
            'urlPdf' => route('web.recibos.pdf', ['id' => $recibo->id, 'formato' => $formato]),
            'urlVolver' => route('web.recibos.index'),
        ], $formato));
    }

    public function imprimir(Request $request, $id)
    {
        $recibo = $this->propio($id);
        $formato = ReciboService::formatoValido($request->query('formato'));

        return response($this->recibos->html($recibo, 'imprimir', [
            'urlVolver' => route('web.recibos.index'),
            'urlPdf' => route('web.recibos.pdf', ['id' => $recibo->id, 'formato' => $formato]),
        ], $formato));
    }

    public function pdf(Request $request, $id)
    {
        $recibo = $this->propio($id);
        $formato = ReciboService::formatoValido($request->query('formato'));

        return $this->respuestaPdf($recibo, 'attachment', route('web.recibos.imprimir', ['id' => $recibo->id, 'formato' => $formato]), null, $formato);
    }

    /** Enlace seguro (firmado) que llega por correo o WhatsApp: no exige iniciar sesión pero sí una firma válida. */
    public function firmado(Recibo $recibo)
    {
        return $this->respuestaPdf($recibo, 'inline', null, $this->recibos->html($recibo, 'pantalla'));
    }

    public function reenviarCorreo($id)
    {
        $recibo = $this->propio($id);
        $envio = $this->envios->correo($recibo);

        [$mensaje, $icono] = match ($envio->estado) {
            EnvioRecibo::ENVIADO => ["Te enviamos el recibo {$recibo->numero} a {$envio->destino}.", 'success'],
            EnvioRecibo::NO_CONFIGURADO => ['El envío por correo todavía no está disponible en la tienda. Puedes descargar o imprimir tu recibo desde aquí.', 'info'],
            default => ['No pudimos enviar el correo: ' . ($envio->error ?: 'error desconocido') . ' Reintentaremos automáticamente.', 'error'],
        };

        return back()->with('mensaje', $mensaje)->with('icono', $icono);
    }

    public function solicitarWhatsapp($id)
    {
        $recibo = $this->propio($id);

        if ($this->envios->whatsappConfigurado()) {
            $envio = $this->envios->whatsapp($recibo);

            [$mensaje, $icono] = match ($envio->estado) {
                EnvioRecibo::ENVIADO => ['Te enviamos el recibo por WhatsApp.', 'success'],
                default => ['No pudimos enviar el WhatsApp: ' . ($envio->error ?: 'error desconocido'), 'error'],
            };

            return back()->with('mensaje', $mensaje)->with('icono', $icono);
        }

        // Sin la API de WhatsApp configurada no se envía nada automáticamente: se abre el chat del negocio con la solicitud escrita
        $enlace = $this->envios->enlaceSolicitud($recibo, Ajuste::first()?->whatsappUrl());

        if ($enlace) {
            return redirect()->away($enlace);
        }

        return back()->with('mensaje', 'El envío por WhatsApp todavía no está disponible. Descarga o imprime tu recibo desde aquí.')->with('icono', 'info');
    }

    private function propio($id): Recibo
    {
        return Recibo::where('usuario_id', Auth::id())->findOrFail($id);
    }

    private function respuestaPdf(Recibo $recibo, string $disposicion, ?string $alternativa, ?string $htmlSiNoHayPdf = null, string $formato = 'carta')
    {
        $pdf = $this->recibos->pdfGuardado($recibo, $formato);

        if ($pdf === null) {
            // dompdf no está instalado: se muestra el recibo para imprimirlo o guardarlo como PDF desde el navegador
            return $htmlSiNoHayPdf !== null
                ? response($htmlSiNoHayPdf)
                : redirect($alternativa)->with('mensaje', 'En la ventana de impresión elige "Guardar como PDF".')->with('icono', 'info');
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposicion . '; filename="' . $recibo->nombreArchivo() . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }
}
