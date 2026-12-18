<?php

namespace App\Services;

use App\Mail\ReciboMail;
use App\Models\EnvioRecibo;
use App\Models\Recibo;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Entrega de recibos por correo y WhatsApp. Cada intento queda registrado con su resultado real:
 * si un canal no está configurado se anota como "sin configurar" y NO se simula ningún envío.
 */
class EnvioReciboService
{
    public function enviarTodos(Recibo $recibo): void
    {
        $recibo->loadMissing('usuario');

        $this->correo($recibo);
        $this->whatsapp($recibo);
    }

    /* ------------------------------------------------------------------ correo */

    public function correoConfigurado(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null, ''], true);
    }

    public function correo(Recibo $recibo, ?string $destino = null): EnvioRecibo
    {
        $recibo->loadMissing('usuario');
        $destino = $destino ?: ($recibo->usuario->email ?? null);
        $envio = $this->nuevoEnvio($recibo, EnvioRecibo::CORREO, $destino);

        if (! $destino) {
            return $this->marcar($envio, EnvioRecibo::FALLIDO, 'El cliente no tiene correo registrado.', definitivo: true);
        }

        if (! $this->correoConfigurado()) {
            return $this->marcar($envio, EnvioRecibo::NO_CONFIGURADO, "El correo del sistema no está configurado (MAIL_MAILER=" . config('mail.default') . '). Configura MAIL_* en el archivo .env.');
        }

        return $this->ejecutarCorreo($envio, $recibo);
    }

    private function ejecutarCorreo(EnvioRecibo $envio, Recibo $recibo): EnvioRecibo
    {
        try {
            $recibos = app(ReciboService::class);
            $pdf = $recibos->pdfGuardado($recibo);

            Mail::to($envio->destino)->send(new ReciboMail($recibo, $recibos->enlaceFirmado($recibo), $pdf));

            $envio->update(['intentos' => $envio->intentos + 1, 'estado' => EnvioRecibo::ENVIADO, 'error' => null, 'enviado_at' => now(), 'proximo_intento_at' => null]);
        } catch (\Throwable $e) {
            Log::warning('Falló el envío del recibo por correo', ['recibo' => $recibo->numero, 'error' => $e->getMessage()]);
            $this->marcar($envio, EnvioRecibo::FALLIDO, $e->getMessage());
        }

        return $envio;
    }

    /* ---------------------------------------------------------------- WhatsApp */

    public function whatsappConfigurado(): bool
    {
        return filled(config('tienda.whatsapp.token')) && filled(config('tienda.whatsapp.phone_id'));
    }

    /** Deja solo dígitos con código de país (si trae 8 dígitos se asume Bolivia, 591). */
    public static function normalizarNumero(?string $numero): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $numero);

        if (strlen($digitos) === 8) {
            $digitos = '591' . $digitos;
        }

        return strlen($digitos) >= 10 && strlen($digitos) <= 15 ? $digitos : null;
    }

    public function whatsapp(Recibo $recibo, ?string $numero = null): EnvioRecibo
    {
        $recibo->loadMissing('usuario');
        $numero = self::normalizarNumero($numero ?: ($recibo->usuario?->numeroWhatsapp()));
        $envio = $this->nuevoEnvio($recibo, EnvioRecibo::WHATSAPP, $numero);

        if (! $numero) {
            return $this->marcar($envio, EnvioRecibo::FALLIDO, 'El cliente no tiene un número de WhatsApp válido.', definitivo: true);
        }

        if (! $this->whatsappConfigurado()) {
            return $this->marcar($envio, EnvioRecibo::NO_CONFIGURADO, 'Falta configurar WHATSAPP_TOKEN y WHATSAPP_PHONE_ID en el archivo .env.');
        }

        return $this->ejecutarWhatsapp($envio, $recibo);
    }

    private function ejecutarWhatsapp(EnvioRecibo $envio, Recibo $recibo): EnvioRecibo
    {
        try {
            $enlace = app(ReciboService::class)->enlaceFirmado($recibo);
            $total = $recibo->divisa . ' ' . number_format((float) $recibo->total, 2, '.', '');
            $nombre = $recibo->datos['cliente']['nombre'] ?? 'cliente';
            $tienda = $recibo->datos['negocio']['nombre'] ?? config('app.name');
            $config = config('tienda.whatsapp');

            if (filled($config['plantilla'])) {
                $mensaje = [
                    'type' => 'template',
                    'template' => [
                        'name' => $config['plantilla'],
                        'language' => ['code' => $config['idioma']],
                        'components' => [[
                            'type' => 'body',
                            'parameters' => array_map(fn ($t) => ['type' => 'text', 'text' => (string) $t], [$nombre, $recibo->numero, $total, $enlace]),
                        ]],
                    ],
                ];
            } else {
                // Mensaje libre: WhatsApp solo lo entrega si el cliente escribió al negocio en las últimas 24 h
                $mensaje = [
                    'type' => 'text',
                    'text' => ['preview_url' => true, 'body' => "Hola {$nombre}, confirmamos tu compra en {$tienda}.\nRecibo {$recibo->numero} por {$total}.\nDescárgalo aquí: {$enlace}"],
                ];
            }

            $respuesta = Http::withToken($config['token'])->timeout(20)->acceptJson()
                ->post("https://graph.facebook.com/{$config['version']}/{$config['phone_id']}/messages", array_merge([
                    'messaging_product' => 'whatsapp',
                    'to' => $envio->destino,
                ], $mensaje));

            if (! $respuesta->successful()) {
                throw new \RuntimeException('WhatsApp respondió ' . $respuesta->status() . ': ' . ($respuesta->json('error.message') ?? $respuesta->body()));
            }

            $envio->update([
                'intentos' => $envio->intentos + 1,
                'estado' => EnvioRecibo::ENVIADO,
                'error' => null,
                'referencia' => $respuesta->json('messages.0.id'),
                'enviado_at' => now(),
                'proximo_intento_at' => null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Falló el envío del recibo por WhatsApp', ['recibo' => $recibo->numero, 'error' => $e->getMessage()]);
            $this->marcar($envio, EnvioRecibo::FALLIDO, $e->getMessage());
        }

        return $envio;
    }

    /**
     * Enlace de WhatsApp (wa.me) al número del CLIENTE con el recibo listo para enviarle.
     * Sirve cuando no hay API de Meta: el personal solo pulsa "Enviar" y WhatsApp abre el chat con el mensaje escrito.
     */
    public function enlaceChatCliente(Recibo $recibo): ?string
    {
        $recibo->loadMissing('usuario');
        $numero = self::normalizarNumero($recibo->usuario?->numeroWhatsapp() ?: ($recibo->datos['cliente']['telefono'] ?? null));

        if (! $numero) {
            return null;
        }

        $enlace = app(ReciboService::class)->enlaceFirmado($recibo);
        $nombre = $recibo->datos['cliente']['nombre'] ?? 'cliente';
        $tienda = $recibo->datos['negocio']['nombre'] ?? config('app.name');
        $texto = "Hola {$nombre}, gracias por tu compra en {$tienda}. Aquí está tu recibo {$recibo->numero}: {$enlace}";

        return 'https://wa.me/' . $numero . '?text=' . rawurlencode($texto);
    }

    /** Enlace para que el cliente pida su recibo por WhatsApp escribiendo al negocio (cuando no hay API configurada). */
    public function enlaceSolicitud(Recibo $recibo, ?string $enlaceNegocio): ?string
    {
        if (! $enlaceNegocio || ! str_starts_with($enlaceNegocio, 'https://wa.me/')) {
            return null;
        }

        $texto = "Hola, quisiera recibir mi recibo {$recibo->numero} (pedido #{$recibo->orden_id}).";

        return $enlaceNegocio . (str_contains($enlaceNegocio, '?') ? '&' : '?') . 'text=' . rawurlencode($texto);
    }

    /* ------------------------------------------------------------- reintentos */

    /** Reintenta los envíos fallidos (con espera creciente) y los que estaban sin configurar y ya lo están. */
    public function reintentarPendientes(): int
    {
        $hechos = 0;

        EnvioRecibo::with('recibo.usuario')
            ->whereIn('estado', [EnvioRecibo::FALLIDO, EnvioRecibo::NO_CONFIGURADO])
            ->where('intentos', '<', EnvioRecibo::MAX_INTENTOS)
            ->where(fn ($q) => $q->whereNull('proximo_intento_at')->orWhere('proximo_intento_at', '<=', now()))
            ->orderBy('id')->limit(50)->get()
            ->each(function (EnvioRecibo $envio) use (&$hechos) {
                if (! $envio->recibo || ! $envio->destino) {
                    return;
                }

                if ($envio->canal === EnvioRecibo::CORREO && $this->correoConfigurado()) {
                    $this->ejecutarCorreo($envio, $envio->recibo);
                    $hechos++;
                } elseif ($envio->canal === EnvioRecibo::WHATSAPP && $this->whatsappConfigurado()) {
                    $this->ejecutarWhatsapp($envio, $envio->recibo);
                    $hechos++;
                }
            });

        return $hechos;
    }

    /* ---------------------------------------------------------------- interno */

    private function nuevoEnvio(Recibo $recibo, string $canal, ?string $destino): EnvioRecibo
    {
        return EnvioRecibo::create(['recibo_id' => $recibo->id, 'canal' => $canal, 'destino' => $destino, 'estado' => EnvioRecibo::PENDIENTE]);
    }

    /** Anota un resultado no exitoso. Con $definitivo no se vuelve a intentar solo. */
    private function marcar(EnvioRecibo $envio, string $estado, string $error, bool $definitivo = false): EnvioRecibo
    {
        $intentos = (int) $envio->intentos + ($estado === EnvioRecibo::FALLIDO ? 1 : 0);
        $espera = min(240, 5 * (2 ** max(0, $intentos - 1))); // 5, 10, 20, 40, 80... minutos

        $envio->update([
            'estado' => $estado,
            'intentos' => $definitivo ? EnvioRecibo::MAX_INTENTOS : $intentos,
            'error' => mb_substr($error, 0, 1000),
            'proximo_intento_at' => $definitivo ? null : now()->addMinutes($espera),
        ]);

        return $envio;
    }
}
