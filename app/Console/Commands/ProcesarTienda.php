<?php

namespace App\Console\Commands;

use App\Services\AlertaService;
use App\Services\EnvioReciboService;
use App\Services\MetricasService;
use App\Services\ReciboService;
use App\Services\VentaService;
use Illuminate\Console\Command;

class ProcesarTienda extends Command
{
    protected $signature = 'tienda:procesar';

    protected $description = 'Cancela pedidos QR vencidos, recalcula estrellas y alertas, emite recibos faltantes y reintenta los envíos pendientes';

    public function handle(VentaService $ventas, MetricasService $metricas, AlertaService $alertas, ReciboService $recibos, EnvioReciboService $envios): int
    {
        $vencidos = $ventas->vencerPendientes();
        $this->info("Pedidos QR vencidos cancelados: {$vencidos}");

        $productos = $metricas->recalcular();
        $this->info("Productos con métricas recalculadas: {$productos}");

        $alertas->sincronizar();
        $this->info('Alertas sincronizadas.');

        // Ventas pagadas que se quedaron sin recibo (por ejemplo, anteriores a este módulo). No avisa al cliente.
        $emitidos = $recibos->emitirFaltantes();
        $this->info("Recibos emitidos que faltaban: {$emitidos}");

        // Envíos por correo / WhatsApp que fallaron o estaban sin configurar y ya se pueden hacer
        $reintentados = $envios->reintentarPendientes();
        $this->info("Envíos de recibos reintentados: {$reintentados}");

        return self::SUCCESS;
    }
}
