<?php

namespace App\Services;

use DomainException;

/**
 * Unica fuente de verdad de las formulas de costos (F1 a F13).
 * No hay IVA, credito fiscal ni IT: el precio de venta es el precio final.
 * Solo se redondea al final y a 2 decimales (mitad hacia arriba). Los pasos intermedios no se redondean.
 *
 *  F1  I_i  = c_i * u_i                 F8  CU_i = C_i / u_i
 *  F2  I_T  = SUM(I_i)                  F9  PV_i = CU_i / (1 - m)
 *  F3  p_v  = G_v / I_T                 F10 g_i  = PV_i - CU_i
 *  F4  p_f  = G_f / I_T                 F11 GT_i = g_i * u_i
 *  F5  V_i  = I_i * p_v                 F12 PV_USD = PV_i / TC
 *  F6  F_i  = I_i * p_f                 F13 Utilidad orden = SUM((pc_j - cu_j) * q_j)
 *  F7  C_i  = I_i + V_i + F_i + A_i
 */
class CostoService
{
    /** Redondeo final: 2 decimales, mitad hacia arriba. */
    public static function redondear(float $monto): float
    {
        return round($monto, 2, PHP_ROUND_HALF_UP);
    }

    /** m debe cumplir 0 <= m < 1. */
    public static function validarMargen(float $m): void
    {
        if ($m < 0 || $m >= 1) {
            throw new DomainException('El margen de ganancia debe ser mayor o igual a 0 % y menor que 100 %.');
        }
    }

    /** F1 */
    public static function inversion(float $costoCompra, float $unidades): float
    {
        if ($unidades <= 0) {
            throw new DomainException('Las unidades compradas deben ser mayores que cero.');
        }

        return $costoCompra * $unidades;
    }

    /** F3 y F4: porcentaje de un gasto sobre la inversion total del lote. */
    public static function porcentajeGasto(float $gasto, float $inversionTotal): float
    {
        if ($inversionTotal <= 0) {
            throw new DomainException('La inversion total del lote debe ser mayor que cero.');
        }

        return $gasto / $inversionTotal;
    }

    /** F8: costo unitario real a partir del costo de compra, el factor de gastos (p_v + p_f) y el costo adicional por unidad. */
    public static function costoUnitario(float $costoCompra, float $factorGastos, float $adicionalPorUnidad = 0.0): float
    {
        return $costoCompra * (1 + $factorGastos) + $adicionalPorUnidad;
    }

    /** F9: precio de venta con el margen sobre el precio de venta. $margen va como fraccion (0.35). Sale redondeado a 2 decimales. */
    public static function precioVenta(float $costoUnitario, float $margen): float
    {
        self::validarMargen($margen);

        return self::redondear($costoUnitario / (1 - $margen));
    }

    /** F9 sin redondear (para calcular F10 y F11 con el valor exacto). */
    public static function precioVentaExacto(float $costoUnitario, float $margen): float
    {
        self::validarMargen($margen);

        return $costoUnitario / (1 - $margen);
    }

    /** F12 */
    public static function precioUsd(float $precioVenta, float $tipoCambio): float
    {
        if ($tipoCambio <= 0) {
            throw new DomainException('El tipo de cambio debe ser mayor que cero.');
        }

        return self::redondear($precioVenta / $tipoCambio);
    }

    /**
     * F13: utilidad de una orden con el costo unitario guardado al momento de vender.
     *
     * @param  iterable<array{precio: float|int|string, costo: float|int|string, cantidad: int|float}>  $lineas
     */
    public static function utilidadOrden(iterable $lineas): float
    {
        $total = 0.0;

        foreach ($lineas as $l) {
            $total += ((float) $l['precio'] - (float) $l['costo']) * (float) $l['cantidad'];
        }

        return self::redondear($total);
    }

    /**
     * Calculo completo de un producto dentro de un lote (F1 a F11).
     *
     * @return array{I: float, V: float, F: float, C: float, CU: float, PV: float, g: float, GT: float}
     */
    public static function producto(
        float $costoCompra,
        float $unidades,
        float $inversionTotal,
        float $gastoViaje,
        float $gastoFijo,
        float $margen,
        float $adicionalPorUnidad = 0.0,
    ): array {
        $I = self::inversion($costoCompra, $unidades);
        $pv = self::porcentajeGasto($gastoViaje, $inversionTotal);
        $pf = self::porcentajeGasto($gastoFijo, $inversionTotal);
        $V = $I * $pv;
        $F = $I * $pf;
        $C = $I + $V + $F + ($adicionalPorUnidad * $unidades);
        $CU = $C / $unidades;
        $PV = self::precioVentaExacto($CU, $margen);
        $g = $PV - $CU;

        return [
            'I' => self::redondear($I),
            'V' => self::redondear($V),
            'F' => self::redondear($F),
            'C' => self::redondear($C),
            'CU' => self::redondear($CU),
            'PV' => self::redondear($PV),
            'g' => self::redondear($g),
            'GT' => self::redondear($g * $unidades),
        ];
    }
}
