<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Orden;
use App\Models\Producto;
use Illuminate\Support\Facades\Cache;

/**
 * Alertas del panel. Las de stock y pagos pendientes se recalculan según el estado real
 * (aparecen y se resuelven solas); las de ventas y errores se crean cuando ocurre el evento.
 */
class AlertaService
{
    private const TIPOS_STOCK = ['agotado', 'por_agotarse', 'stock_bajo', 'alta_demanda'];

    public function evaluarProducto(?Producto $p): void
    {
        if (! $p) {
            return;
        }

        $activas = Alerta::activas()->where('producto_id', $p->id)->whereIn('tipo', self::TIPOS_STOCK)->get()->keyBy('tipo');
        $deseadas = [];

        if (! $p->trashed()) {
            $reorden = $p->puntoReorden();
            $cobertura = $p->diasDeCobertura();
            $sugerida = max((int) ceil((float) $p->venta_diaria * 30) - $p->stock, ($p->stock_minimo * 2) - $p->stock, 1);

            if ($p->stock <= 0) {
                $deseadas['agotado'] = ['alta', "Agotado: {$p->nombre}", "No quedan unidades. Reposición sugerida: {$sugerida}."];
            } elseif ($p->stock <= $reorden) {
                if ($cobertura !== null && $cobertura <= $p->dias_reposicion) {
                    $deseadas['por_agotarse'] = ['alta', "Por agotarse: {$p->nombre}", "Quedan {$p->stock} unidades y alcanzan para {$cobertura} días al ritmo actual de ventas (reponer tarda {$p->dias_reposicion}). Reposición sugerida: {$sugerida}."];
                } else {
                    $deseadas['stock_bajo'] = ['media', "Stock bajo: {$p->nombre}", "Quedan {$p->stock} unidades (punto de reposición: {$reorden}). Reposición sugerida: {$sugerida}."];
                }
            }

            if ($p->stock > 0 && (int) $p->estrellas >= 4 && $p->stock <= $reorden * 2) {
                $deseadas['alta_demanda'] = ['media', "Alta demanda: {$p->nombre}", "Es de los más vendidos ({$p->estrellas} estrellas) y el stock se acerca al punto de reposición."];
            }
        }

        foreach ($activas as $tipo => $alerta) {
            if (! isset($deseadas[$tipo])) {
                $alerta->update(['resuelta_at' => now()]);
            }
        }

        foreach ($deseadas as $tipo => [$prioridad, $titulo, $mensaje]) {
            $existente = $activas->get($tipo);
            if ($existente) {
                $existente->update(['prioridad' => $prioridad, 'titulo' => $titulo, 'mensaje' => $mensaje]);
            } else {
                Alerta::create(['tipo' => $tipo, 'prioridad' => $prioridad, 'titulo' => $titulo, 'mensaje' => $mensaje, 'producto_id' => $p->id]);
            }
        }
    }

    /** Recalcula todas las alertas de stock y de pagos pendientes. */
    public function sincronizar(): void
    {
        Producto::withTrashed()->orderBy('id')->chunkById(100, function ($productos) {
            foreach ($productos as $p) {
                $this->evaluarProducto($p);
            }
        });

        // Pagos QR pendientes de verificar
        $pendientes = Orden::where('estado_pago', Orden::PAGO_PENDIENTE)->get();
        $activas = Alerta::activas()->where('tipo', 'pago_pendiente')->get()->keyBy('orden_id');

        foreach ($pendientes as $orden) {
            $horas = (int) $orden->created_at->diffInHours(now());
            $prioridad = $horas >= 12 ? 'alta' : 'media';
            $titulo = "Pago pendiente: pedido #{$orden->id}";
            $mensaje = "{$orden->divisa} " . number_format($orden->total, 2, '.', '') . " por QR esperando verificación desde hace {$horas} h.";

            if ($existente = $activas->get($orden->id)) {
                $existente->update(['prioridad' => $prioridad, 'titulo' => $titulo, 'mensaje' => $mensaje]);
            } else {
                Alerta::create(['tipo' => 'pago_pendiente', 'prioridad' => $prioridad, 'titulo' => $titulo, 'mensaje' => $mensaje, 'orden_id' => $orden->id]);
            }
        }

        foreach ($activas as $ordenId => $alerta) {
            if (! $pendientes->contains('id', $ordenId)) {
                $alerta->update(['resuelta_at' => now()]);
            }
        }

        // Las notificaciones de venta se archivan solas a los 3 días
        Alerta::activas()->where('tipo', 'venta')->where('created_at', '<', now()->subDays(3))->update(['resuelta_at' => now()]);
    }

    /** Sincroniza como máximo cada 10 minutos (se usa al abrir el panel). */
    public function sincronizarSiHaceFalta(): void
    {
        try {
            if (Cache::add('alertas_sincronizadas', 1, 600)) {
                $this->sincronizar();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function pagoPendiente(Orden $orden): void
    {
        Alerta::create([
            'tipo' => 'pago_pendiente', 'prioridad' => 'media', 'orden_id' => $orden->id,
            'titulo' => "Pago pendiente: pedido #{$orden->id}",
            'mensaje' => "{$orden->divisa} " . number_format($orden->total, 2, '.', '') . ' por QR esperando verificación (referencia ' . $orden->transaccion_id . ').',
        ]);
    }

    public function venta(Orden $orden): void
    {
        Alerta::create([
            'tipo' => 'venta', 'prioridad' => 'baja', 'orden_id' => $orden->id,
            'titulo' => "Venta realizada: pedido #{$orden->id}",
            'mensaje' => "{$orden->divisa} " . number_format($orden->total, 2, '.', '') . ' (' . $orden->metodo_pago . ').',
        ]);
    }

    public function error(string $titulo, string $mensaje, ?int $ordenId = null): void
    {
        Alerta::create(['tipo' => 'error_transaccion', 'prioridad' => 'alta', 'titulo' => $titulo, 'mensaje' => $mensaje, 'orden_id' => $ordenId]);
    }

    public function pedidoVencido(Orden $orden): void
    {
        Alerta::create([
            'tipo' => 'pago_vencido', 'prioridad' => 'media', 'orden_id' => $orden->id,
            'titulo' => "Pedido vencido: #{$orden->id}",
            'mensaje' => 'No se verificó el pago a tiempo; se canceló y el stock volvió al inventario.',
        ]);
    }
}
