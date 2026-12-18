<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Orden;
use App\Models\Recibo;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

/**
 * Emite el recibo comercial de una venta pagada (uno solo por pedido), lo guarda,
 * genera su PDF y avisa al cliente. El recibo NO es una factura fiscal.
 */
class ReciboService
{
    /** Formatos de impresión. Los tickets térmicos usan el ancho del rollo (80 mm o 58 mm) y el largo se ajusta al contenido. */
    public const FORMATOS = [
        'carta' => ['etiqueta' => 'Carta (8,5 x 11")', 'ancho' => null],
        'termica80' => ['etiqueta' => 'Ticket térmico 80 mm', 'ancho' => 80],
        'termica58' => ['etiqueta' => 'Ticket térmico 58 mm', 'ancho' => 58],
    ];

    public static function formatoValido(?string $formato): string
    {
        return array_key_exists((string) $formato, self::FORMATOS) ? (string) $formato : 'carta';
    }

    public static function etiquetasFormatos(): array
    {
        return array_map(fn ($f) => $f['etiqueta'], self::FORMATOS);
    }

    /** Largo estimado (mm) de un ticket: cabecera + líneas de producto + totales y pie. */
    public static function altoTicketMm(Recibo $recibo, string $formato): int
    {
        $lineas = count($recibo->datos['items'] ?? []);
        $porProducto = $formato === 'termica58' ? 19 : 15;

        return 105 + $lineas * $porProducto + (filled($recibo->datos['observaciones'] ?? null) ? 20 : 0);
    }

    public function __construct(private AvisoService $avisos, private EnvioReciboService $envios)
    {
    }

    /** Crea el recibo si la venta está pagada. Si ya existe devuelve el mismo: nunca se duplica. */
    public function emitir(Orden $orden): ?Recibo
    {
        if ($orden->estado_pago !== Orden::PAGO_COMPLETADO) {
            return null;
        }

        $existente = Recibo::where('orden_id', $orden->id)->first();
        if ($existente) {
            return $existente;
        }

        $orden->loadMissing('detalles.producto.imagenes');

        try {
            $recibo = Recibo::create([
                'numero' => Recibo::numeroPara($orden->id),
                'orden_id' => $orden->id,
                'usuario_id' => $orden->usuario_id,
                'total' => $orden->total,
                'divisa' => $orden->divisa,
                'metodo_pago' => $orden->metodo_pago,
                'transaccion_id' => $orden->transaccion_id,
                'emitido_at' => $orden->pagado_at ?? now(),
                'datos' => $this->armarDatos($orden),
            ]);
        } catch (QueryException $e) {
            // Dos confirmaciones simultáneas: lo frena el índice único de la base de datos
            $existente = Recibo::where('orden_id', $orden->id)->first();
            if ($existente) {
                return $existente;
            }
            throw $e;
        }

        $this->guardarPdf($recibo);

        return $recibo;
    }

    /** Emite el recibo y, la primera vez, notifica al cliente y lo envía por los canales configurados. */
    public function emitirYNotificar(Orden $orden): ?Recibo
    {
        $recibo = $this->emitir($orden);

        if (! $recibo || ! $recibo->wasRecentlyCreated || ! $orden->usuario_id) {
            return $recibo;
        }

        $this->avisos->crear(
            $orden->usuario_id, 'pago_confirmado', 'Pago confirmado',
            "Confirmamos el pago de tu pedido #{$orden->id}.", route('web.pedidos.show', $orden->id)
        );
        $this->avisos->crear(
            $orden->usuario_id, 'recibo', 'Tu recibo está listo',
            "Recibo {$recibo->numero} por {$recibo->divisa} " . number_format((float) $recibo->total, 2, '.', ''),
            route('web.recibos.show', $recibo->id)
        );

        // Un problema al enviar (correo/WhatsApp) nunca debe tumbar la emisión del recibo ni generar la alerta "falta el recibo"
        try {
            $this->envios->enviarTodos($recibo);
        } catch (\Throwable $e) {
            Log::error('No se pudo registrar el envío del recibo', ['recibo' => $recibo->numero, 'error' => $e->getMessage()]);
        }

        return $recibo;
    }

    /** Copia fija del contenido del recibo. */
    public function armarDatos(Orden $orden): array
    {
        $ajuste = Ajuste::first();
        $usuario = $orden->usuario_id ? User::withTrashed()->find($orden->usuario_id) : null;

        $items = $orden->detalles->map(fn ($d) => [
            'producto' => $d->producto->nombre ?? 'Producto eliminado',
            'codigo' => $d->producto->codigo ?? null,
            'cantidad' => (int) $d->cantidad,
            'precio' => (float) $d->precio,
            'subtotal' => round((float) $d->precio * (int) $d->cantidad, 2),
            'imagen' => $d->producto?->imagenes?->first()?->imagen,
        ])->values()->all();

        $subtotal = round(collect($items)->sum('subtotal'), 2);

        return [
            'negocio' => [
                'nombre' => $ajuste->nombre ?? config('app.name'),
                'descripcion' => $ajuste->descripcion ?? null,
                'sucursal' => $ajuste->sucursal ?? null,
                'direccion' => $ajuste->direccion ?? null,
                'telefono' => $ajuste->telefono ?? null,
                'email' => $ajuste->email ?? null,
                'web' => $ajuste->pagina_web ?? null,
                'logo' => $ajuste->logo ?? null,
            ],
            'cliente' => [
                'nombre' => $usuario->name ?? ($orden->cliente_nombre ?: 'Cliente de mostrador'),
                'email' => $usuario->email ?? null,
                'telefono' => $usuario ? $usuario->numeroWhatsapp() : null,
            ],
            'pedido' => [
                'id' => $orden->id,
                'fecha' => $orden->created_at?->format('d/m/Y H:i'),
                'origen' => $orden->esMostrador() ? 'Venta en mostrador' : 'Tienda en línea',
                'envio' => $orden->direccion_envio,
            ],
            'items' => $items,
            'divisa_items' => $ajuste->divisa ?? $orden->divisa,
            'subtotal' => $subtotal,
            'descuento' => max(0.0, round($subtotal - $orden->totalBase(), 2)),
            'total_base' => $orden->totalBase(),
            'tipo_cambio' => $orden->tipo_cambio ? (float) $orden->tipo_cambio : null,
            'pago' => [
                'metodo' => $orden->metodo_pago,
                'estado' => 'Pagado',
                'transaccion' => $orden->transaccion_id,
                'fecha' => ($orden->pagado_at ?? now())->format('d/m/Y H:i'),
            ],
            'observaciones' => $orden->nota_admin,
        ];
    }

    /** HTML del recibo (para pantalla, impresión o PDF) en el formato elegido: carta o ticket térmico. */
    public function html(Recibo $recibo, string $modo = 'pantalla', array $extra = [], string $formato = 'carta'): string
    {
        $formato = self::formatoValido($formato);
        $ancho = self::FORMATOS[$formato]['ancho'];

        return View::make($ancho ? 'recibos.termica' : 'recibos.carta', array_merge(['urlPdf' => null, 'urlVolver' => null], $extra, [
            'recibo' => $recibo,
            'd' => $recibo->datos,
            'modo' => $modo,
            'formato' => $formato,
            'formatos' => self::etiquetasFormatos(),
            'anchoMm' => $ancho,
            'altoMm' => $ancho ? self::altoTicketMm($recibo, $formato) : null,
        ]))->render();
    }

    public function pdfDisponible(): bool
    {
        return class_exists(\Dompdf\Dompdf::class);
    }

    /** Binario del PDF, o null si la librería dompdf no está instalada. */
    public function pdf(Recibo $recibo, string $formato = 'carta'): ?string
    {
        $formato = self::formatoValido($formato);
        $ancho = self::FORMATOS[$formato]['ancho'];
        if (! $this->pdfDisponible()) {
            return null;
        }

        $opciones = new \Dompdf\Options();
        $opciones->set('defaultFont', 'DejaVu Sans');
        $opciones->set('isHtml5ParserEnabled', true);
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('chroot', [base_path(), storage_path()]);

        $temporal = storage_path('app/dompdf');
        if (! is_dir($temporal)) {
            @mkdir($temporal, 0775, true);
        }
        $opciones->set('tempDir', $temporal);
        $opciones->set('fontCache', $temporal);

        $dompdf = new \Dompdf\Dompdf($opciones);
        if ($ancho) {
            // Ticket: ancho del rollo y largo según el contenido (1 mm = 2,8346 puntos)
            $dompdf->setPaper([0, 0, $ancho * 2.8346, self::altoTicketMm($recibo, $formato) * 2.8346]);
        } else {
            $dompdf->setPaper('letter', 'portrait'); // 8,5 x 11 pulgadas
        }
        $dompdf->loadHtml($this->html($recibo, 'pdf', [], $formato), 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    /** PDF del recibo: el guardado o, si falta, uno nuevo (que se vuelve a guardar). */
    public function pdfGuardado(Recibo $recibo, string $formato = 'carta'): ?string
    {
        // Solo el formato carta se guarda en disco; los tickets se generan al momento
        if (self::formatoValido($formato) !== 'carta') {
            return $this->pdf($recibo, $formato);
        }

        if ($recibo->pdf_path && Storage::disk('local')->exists($recibo->pdf_path)) {
            return Storage::disk('local')->get($recibo->pdf_path);
        }

        return $this->guardarPdf($recibo);
    }

    /** Genera y guarda el PDF en el disco privado. Devuelve el binario o null. */
    public function guardarPdf(Recibo $recibo): ?string
    {
        try {
            $binario = $this->pdf($recibo);
            if ($binario === null) {
                return null;
            }

            $ruta = 'recibos/' . $recibo->numero . '.pdf';
            Storage::disk('local')->put($ruta, $binario);
            $recibo->update(['pdf_path' => $ruta]);

            return $binario;
        } catch (\Throwable $e) {
            Log::error('No se pudo generar el PDF del recibo', ['recibo' => $recibo->numero, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /** Enlace seguro (firmado y con vencimiento) para ver el recibo sin iniciar sesión. */
    public function enlaceFirmado(Recibo $recibo): string
    {
        return URL::temporarySignedRoute('recibos.firmado', now()->addDays(config('tienda.dias_enlace_recibo', 30)), ['recibo' => $recibo->id]);
    }

    /** Emite los recibos de ventas pagadas que todavía no tienen uno (sin notificar). Devuelve cuántos creó. */
    public function emitirFaltantes(int $limite = 500): int
    {
        $creados = 0;

        Orden::vendidas()->whereDoesntHave('recibo')->orderBy('id')->limit($limite)->get()->each(function (Orden $orden) use (&$creados) {
            try {
                $recibo = $this->emitir($orden);
                if ($recibo && $recibo->wasRecentlyCreated) {
                    $creados++;
                }
            } catch (\Throwable $e) {
                Log::error('No se pudo emitir el recibo faltante', ['orden_id' => $orden->id, 'error' => $e->getMessage()]);
            }
        });

        return $creados;
    }
}
