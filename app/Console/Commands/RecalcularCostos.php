<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\Producto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalcularCostos extends Command
{
    protected $signature = 'tienda:recalcular-costos {--rellenar-ventas : Pone el costo actual en las ventas viejas que no tienen costo guardado}';

    protected $description = 'Recalcula el costo y el precio de venta (F8 y F9) de TODOS los productos existentes con el CostoService';

    public function handle(): int
    {
        $ajuste = Ajuste::first();
        if (! $ajuste) {
            $this->error('Primero guarda los ajustes de la tienda.');

            return self::FAILURE;
        }

        $total = 0;
        $errores = [];

        Producto::$motivoHistorial = 'Correccion de costos (formula F9)';

        try {
            Producto::withTrashed()->with('costos')->chunkById(100, function ($productos) use ($ajuste, &$total, &$errores) {
                foreach ($productos as $p) {
                    try {
                        DB::transaction(function () use ($p, $ajuste) {
                            $p->sincronizarFactorGastos();
                            $p->recalcularPrecio($ajuste);
                        });
                        $total++;
                    } catch (\Throwable $e) {
                        $errores[] = "#{$p->id} {$p->nombre}: " . $e->getMessage();
                    }
                }
            });
        } finally {
            Producto::$motivoHistorial = null;
        }

        $this->info("Productos recalculados: {$total}");

        foreach ($errores as $e) {
            $this->warn($e);
        }

        if ($this->option('rellenar-ventas')) {
            $n = 0;
            DB::table('detalle_ordens')->whereNull('costo')->orderBy('id')->chunkById(200, function ($filas) use (&$n) {
                foreach ($filas as $f) {
                    $p = Producto::withTrashed()->with('costos')->find($f->producto_id);
                    if ($p) {
                        DB::table('detalle_ordens')->where('id', $f->id)->update(['costo' => $p->costo_total]);
                        $n++;
                    }
                }
            });
            $this->info("Ventas viejas sin costo rellenadas con el costo actual: {$n} (es una aproximacion, el costo real de esa fecha no se guardo).");
        }

        return $errores ? self::FAILURE : self::SUCCESS;
    }
}
