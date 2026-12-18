<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Carrito;
use App\Models\Cupon;
use App\Models\CuponUso;
use App\Models\Orden;
use App\Models\User;
use App\Support\Dinero;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Precios con descuentos, promociones y cupones. Es la única fuente de verdad: el carrito, el pago con QR,
 * el pago con PayPal/tarjeta y la venta de mostrador calculan el total con este servicio.
 *
 *   precio de lista  → la promoción vigente más conveniente → el cupón (si es válido) → precio final
 *
 * El precio final de cada línea queda guardado en detalle_ordens.precio (y el de lista en precio_lista),
 * así finanzas, estadísticas y recibos siguen sumando exactamente lo que se cobró.
 */
class DescuentoService
{
    /** Convierte las filas del carrito en los ítems que entiende calcular(). */
    public function itemsDeCarrito(Collection $carritos): array
    {
        return $carritos->filter(fn (Carrito $c) => $c->producto)
            ->map(fn (Carrito $c) => ['producto' => $c->producto, 'cantidad' => (int) $c->cantidad, 'carrito_id' => $c->id])
            ->values()->all();
    }

    /**
     * @param  iterable<array{producto: \App\Models\Producto, cantidad: int, precio_manual?: float|null}>  $items
     * @param  bool  $forzar  respeta el cupón aunque ya no cumpla los límites (pago ya cobrado)
     * @return array{lineas: array, subtotal_lista: float, descuento_promos: float, subtotal: float, descuento_cupon: float, total: float, descuento_total: float, cupon: ?Cupon, error: ?string}
     */
    public function calcular(iterable $items, ?string $codigo = null, ?User $usuario = null, bool $forzar = false): array
    {
        $lineas = [];

        foreach ($items as $item) {
            $producto = $item['producto'];
            $cantidad = (int) $item['cantidad'];
            $lista = (float) $producto->precio_venta;
            $manual = $item['precio_manual'] ?? null;

            if ($manual !== null && $manual !== '') {
                $promo = round((float) $manual, 2);
                $promocion = null;
            } else {
                $info = $producto->precioInfo();
                $promo = $info['final'];
                $promocion = $info['promocion'];
            }

            $lineas[] = [
                'producto' => $producto,
                'carrito_id' => $item['carrito_id'] ?? null,
                'cantidad' => $cantidad,
                'precio_lista' => $lista,
                'precio_promo' => $promo,
                'promocion' => $promocion,
                'precio_final' => $promo,
                'subtotal' => round($promo * $cantidad, 2),
                'cupon_aplicado' => false,
            ];
        }

        $subtotalLista = round(collect($lineas)->sum(fn ($l) => $l['precio_lista'] * $l['cantidad']), 2);
        $subtotal = round(collect($lineas)->sum(fn ($l) => $l['precio_promo'] * $l['cantidad']), 2);

        $resultado = [
            'lineas' => $lineas,
            'subtotal_lista' => $subtotalLista,
            'descuento_promos' => round($subtotalLista - $subtotal, 2),
            'subtotal' => $subtotal,
            'descuento_cupon' => 0.0,
            'total' => $subtotal,
            'descuento_total' => round($subtotalLista - $subtotal, 2),
            'cupon' => null,
            'error' => null,
        ];

        $codigo = Cupon::normalizarCodigo($codigo);

        if ($codigo === '' || $lineas === []) {
            return $resultado;
        }

        $cupon = Cupon::with('productos')->where('codigo', $codigo)->first();

        if (! $cupon) {
            $resultado['error'] = 'Ese código de descuento no existe. Revisa que esté bien escrito.';

            return $resultado;
        }

        if (! $forzar && ($error = $this->errorDeCupon($cupon, $usuario, $subtotal))) {
            $resultado['error'] = $error;

            return $resultado;
        }

        // Líneas a las que se puede aplicar
        $idsPermitidos = $cupon->aplica_a === 'productos' ? $cupon->productos->pluck('id')->all() : null;

        $elegibles = [];
        foreach ($lineas as $i => $linea) {
            if ($idsPermitidos !== null && ! in_array($linea['producto']->id, $idsPermitidos, true)) {
                continue;
            }
            if ($cupon->excluir_en_oferta && $linea['precio_promo'] < $linea['precio_lista']) {
                continue;
            }
            $elegibles[] = $i;
        }

        $baseElegible = round(collect($elegibles)->sum(fn ($i) => $lineas[$i]['subtotal']), 2);

        if ($baseElegible <= 0) {
            $resultado['error'] = $cupon->aplica_a === 'productos' || $cupon->excluir_en_oferta
                ? 'Este cupón no aplica a los productos de tu carrito.'
                : 'Este cupón no se puede aplicar a tu carrito.';

            return $resultado;
        }

        $valor = (float) $cupon->valor;
        $descuentoBruto = $cupon->tipo === 'porcentaje' ? $baseElegible * min($valor, 100) / 100 : min($valor, $baseElegible);

        foreach ($elegibles as $i) {
            $linea = $lineas[$i];

            if ($cupon->tipo === 'porcentaje') {
                $unitario = round($linea['precio_promo'] * (1 - min($valor, 100) / 100), 2);
            } else {
                $descuentoLinea = $descuentoBruto * ($linea['subtotal'] / $baseElegible);
                $unitario = round(($linea['subtotal'] - $descuentoLinea) / max(1, $linea['cantidad']), 2);
            }

            $lineas[$i]['precio_final'] = max(0, $unitario);
            $lineas[$i]['subtotal'] = round($lineas[$i]['precio_final'] * $linea['cantidad'], 2);
            $lineas[$i]['cupon_aplicado'] = true;
        }

        $total = round(collect($lineas)->sum('subtotal'), 2);

        $resultado['lineas'] = $lineas;
        $resultado['cupon'] = $cupon;
        $resultado['total'] = $total;
        $resultado['descuento_cupon'] = round($subtotal - $total, 2);
        $resultado['descuento_total'] = round($subtotalLista - $total, 2);

        return $resultado;
    }

    /** Mensaje de por qué el cupón no sirve (null si se puede usar). */
    public function errorDeCupon(Cupon $cupon, ?User $usuario, float $subtotal): ?string
    {
        $divisa = Ajuste::first()->divisa ?? '';

        if (! $cupon->activo) {
            return 'Este cupón no está activo.';
        }

        if ($cupon->fecha_inicio->isFuture()) {
            return 'Este cupón estará disponible desde el ' . $cupon->fecha_inicio->format('d/m/Y') . '.';
        }

        if ($cupon->fecha_fin !== null && $cupon->fecha_fin->copy()->endOfDay()->isPast()) {
            return 'Este cupón venció el ' . $cupon->fecha_fin->format('d/m/Y') . '.';
        }

        if ($cupon->usos_maximos !== null && $cupon->usos_count >= $cupon->usos_maximos) {
            return 'Este cupón ya alcanzó su límite de usos.';
        }

        if ($cupon->monto_minimo !== null && $subtotal + 0.001 < (float) $cupon->monto_minimo) {
            return 'Este cupón requiere una compra mínima de ' . $divisa . ' ' . Dinero::formato($cupon->monto_minimo) . '.';
        }

        if ($usuario) {
            if ($cupon->usos_por_usuario !== null
                && CuponUso::where('cupon_id', $cupon->id)->where('usuario_id', $usuario->id)->count() >= $cupon->usos_por_usuario) {
                return 'Ya usaste este cupón el máximo de veces permitido.';
            }

            if ($cupon->solo_primera_compra && Orden::where('usuario_id', $usuario->id)
                ->where('estado_pago', '!=', Orden::PAGO_RECHAZADO)->where('estado_orden', '!=', 'Cancelada')->exists()) {
                return 'Este cupón es solo para tu primera compra.';
            }
        }

        return null;
    }

    /**
     * Guarda el uso del cupón en el pedido (llamar dentro de la transacción que crea el pedido).
     * Bloquea el cupón para que dos compras simultáneas no superen el límite de usos.
     */
    public function registrarUso(Orden $orden, array $calculo, ?User $usuario, bool $forzar = false): void
    {
        /** @var ?Cupon $cupon */
        $cupon = $calculo['cupon'] ?? null;

        if (! $cupon) {
            return;
        }

        $actual = Cupon::lockForUpdate()->find($cupon->id);

        if (! $actual) {
            throw new \DomainException('El cupón ya no existe.');
        }

        if (! $forzar) {
            if ($actual->usos_maximos !== null && $actual->usos_count >= $actual->usos_maximos) {
                throw new \DomainException('El cupón ' . $actual->codigo . ' ya alcanzó su límite de usos.');
            }

            if ($usuario && $actual->usos_por_usuario !== null
                && CuponUso::where('cupon_id', $actual->id)->where('usuario_id', $usuario->id)->count() >= $actual->usos_por_usuario) {
                throw new \DomainException('Ya usaste el cupón ' . $actual->codigo . ' el máximo de veces permitido.');
            }
        }

        CuponUso::firstOrCreate(
            ['cupon_id' => $actual->id, 'orden_id' => $orden->id],
            ['usuario_id' => $usuario?->id, 'monto' => $calculo['descuento_cupon']]
        );

        $actual->increment('usos_count');

        $orden->update([
            'cupon_id' => $actual->id,
            'cupon_codigo' => $actual->codigo,
            'descuento_total' => $calculo['descuento_total'],
        ]);
    }

    /** Pedido rechazado o vencido: el cupón vuelve a estar disponible. */
    public function liberarUso(Orden $orden): void
    {
        DB::transaction(function () use ($orden) {
            $usos = CuponUso::where('orden_id', $orden->id)->get();

            foreach ($usos as $uso) {
                Cupon::where('id', $uso->cupon_id)->where('usos_count', '>', 0)->decrement('usos_count');
                $uso->delete();
            }
        });
    }
}
