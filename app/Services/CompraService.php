<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Compra de mercancía a un proveedor: entra al inventario, sale dinero de una cuenta
 * y el costo del producto se actualiza con el costo promedio ponderado.
 * Además la compra se asigna al período que contiene su fecha y se reparten los gastos de ese período
 * (ver RepartoGastos).
 */
class CompraService
{
    public function __construct(private InventarioService $inventario, private FinanzasService $finanzas, private RepartoGastos $reparto)
    {
    }

    /**
     * @param array $datos proveedor_id, fecha, referencia, cuenta_id, notas, actualizar_precio_venta, confirmar_variacion, items[producto_id, cantidad, costo_unitario]
     *
     * @throws \DomainException período cerrado, o costo con variación >30% sin confirmar
     */
    public function registrar(array $datos): Compra
    {
        return DB::transaction(function () use ($datos) {
            $items = collect($datos['items'])->sortBy('producto_id')->values();

            // Un 4 en vez de 40 arruina el costo promedio: se pide confirmar los cambios grandes
            if (empty($datos['confirmar_variacion'])) {
                $this->reparto->validarVariaciones($items);
            }

            // Período de la fecha de la compra (si no existe se abre uno; si está cerrado, no se puede)
            $periodo = $this->reparto->periodoParaFecha($datos['fecha']);

            $total = $items->sum(fn ($i) => (int) $i['cantidad'] * (float) $i['costo_unitario']);

            $compra = Compra::create([
                'periodo_id' => $periodo->id,
                'proveedor_id' => $datos['proveedor_id'],
                'fecha' => $datos['fecha'],
                'referencia' => $datos['referencia'] ?? null,
                'total' => round($total, 2),
                'cuenta_id' => $datos['cuenta_id'],
                'notas' => $datos['notas'] ?? null,
                'usuario_id' => Auth::id(),
            ]);

            foreach ($items as $item) {
                CompraDetalle::create([
                    'compra_id' => $compra->id,
                    'producto_id' => (int) $item['producto_id'],
                    'cantidad' => (int) $item['cantidad'],
                    'costo_unitario' => round((float) $item['costo_unitario'], 2),
                ]);
            }

            // Con la compra ya dentro del período se recalculan sus factores de gastos
            // (y el factor de gastos de los productos), antes de tocar costos y precios
            $this->reparto->recalcular($periodo);

            foreach ($items as $item) {
                $cantidad = (int) $item['cantidad'];
                $costo = round((float) $item['costo_unitario'], 2);

                $producto = Producto::with('costos')->lockForUpdate()->findOrFail($item['producto_id']);
                $stockAntes = (int) $producto->stock;
                $nuevoCosto = $stockAntes > 0
                    ? round(($stockAntes * (float) $producto->precio_compra + $cantidad * $costo) / ($stockAntes + $cantidad), 2)
                    : $costo;

                $this->inventario->mover($producto->id, MovimientoInventario::COMPRA, $cantidad, [
                    'costo' => $costo,
                    'motivo' => "Compra #{$compra->id}",
                    'origen_tipo' => 'compra',
                    'origen_id' => $compra->id,
                ]);

                // Costo promedio ponderado (queda en el historial de precios)
                $producto = Producto::with('costos')->findOrFail($producto->id);
                $producto->precio_compra = $nuevoCosto;
                Producto::$motivoHistorial = "Compra #{$compra->id} (costo promedio)";

                if (! empty($datos['actualizar_precio_venta'])) {
                    $producto->recalcularPrecio();
                } else {
                    $producto->save();
                }

                Producto::$motivoHistorial = null;
            }

            // Los demás productos del período también cambiaron de factor: si se pidió recalcular precios, van todos
            if (! empty($datos['actualizar_precio_venta'])) {
                $this->reparto->aplicarPrecios($periodo->id, "Compra #{$compra->id} (gastos del período)");
            }

            $this->finanzas->registrarCompra($compra->load('proveedor'));

            return $compra;
        });
    }
}
