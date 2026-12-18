<?php

namespace Tests\Unit;

use App\Services\RepartoGastos;
use PHPUnit\Framework\TestCase;

/**
 * Prueba de aceptación de la guía: los 15 productos de la hoja "Inventario" del Excel,
 * viaje Bs 100 y fijos Bs 3.350. Es cálculo puro: no necesita base de datos.
 */
class RepartoGastosTest extends TestCase
{
    /** [nombre, costo c/u, unidades] */
    private const PRODUCTOS = [
        ['AIRPODS PRO 2 GEN', 86, 100], ['AIRPODS PRO 3', 125, 200], ['AIRPODS PRO 4 GEN', 126, 2],
        ['AIRPODS MAX', 193, 9], ['TOMATE T-G3807', 85, 3], ['TOMATE T2466', 65, 15], ['TOMATE T2443', 90, 12],
        ['E & F ARETE', 130, 3], ['E & F DIADEMA', 185, 2], ['CARGADOR XIOMI120W', 75, 5],
        ['CARGADOR SAMSUNG 25W', 25, 5], ['CARGADOR SAMSUNG 35W', 35, 5], ['CUBO CARGADOR 20W', 4, 5],
        ['CABLE C A C', 22, 5], ['CABLE C A L', 20, 5],
    ];

    private function lineas(): array
    {
        return array_map(fn ($p) => ['unidades' => $p[2], 'costo_compra' => $p[1]], self::PRODUCTOS);
    }

    public function test_prueba_de_aceptacion_del_excel(): void
    {
        $r = RepartoGastos::calcular($this->lineas(), 100, 3350);

        $this->assertEquals(39564, $r['total_compra']);
        $this->assertEqualsWithDelta(0.002528, $r['factor_viaje'], 0.000001); // 0,2528 %
        $this->assertEqualsWithDelta(0.084673, $r['factor_fijo'], 0.000001);  // 8,4673 %

        $this->assertEquals(93.50, round($r['costos'][0], 2));  // AirPods Pro 2
        $this->assertEquals(21.74, round($r['costos'][14], 2)); // Cable C-L

        $costoTotal = 0.0; // compra + gastos = 43.014
        foreach (self::PRODUCTOS as $i => $p) {
            $costoTotal += $p[2] * $r['costos'][$i];
        }
        $this->assertEqualsWithDelta(43014, $costoTotal, 0.5);
    }

    public function test_todos_los_productos_absorben_el_mismo_porcentaje(): void
    {
        $r = RepartoGastos::calcular($this->lineas(), 100, 3350);
        $esperado = 1 + 100 / 39564 + 3350 / 39564;

        foreach (self::PRODUCTOS as $i => $p) {
            $this->assertEqualsWithDelta($esperado, $r['costos'][$i] / $p[1], 0.0001);
        }
    }

    public function test_factores_y_costo_por_separado(): void
    {
        $f = RepartoGastos::factores(39564, 100, 3350);

        $this->assertEquals(93.4992, RepartoGastos::costoConGastos(86, $f['factor_viaje'], $f['factor_fijo']));
    }

    public function test_sin_gastos_el_costo_no_cambia(): void
    {
        $r = RepartoGastos::calcular([['unidades' => 3, 'costo_compra' => 10]], 0, 0);

        $this->assertEquals(10.0, $r['costos'][0]);
    }

    public function test_sin_compras_da_error(): void
    {
        $this->expectException(\DomainException::class);

        RepartoGastos::calcular([], 100, 3350);
    }

    public function test_total_cero_da_error(): void
    {
        $this->expectException(\DomainException::class);

        RepartoGastos::factores(0, 100, 0);
    }
}
