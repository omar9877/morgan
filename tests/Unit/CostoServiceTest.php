<?php

namespace Tests\Unit;

use App\Services\CostoService;
use DomainException;
use PHPUnit\Framework\TestCase;

class CostoServiceTest extends TestCase
{
    private const IT = 39564.00;

    public function test_producto_1(): void
    {
        $r = CostoService::producto(86, 100, self::IT, 100, 3350, 0.35);
        $this->assertEqualsWithDelta(8600.00, $r['I'], 0.01);
        $this->assertEqualsWithDelta(9349.92, $r['C'], 0.01);
        $this->assertEqualsWithDelta(93.50, $r['CU'], 0.01);
        $this->assertEqualsWithDelta(143.84, $r['PV'], 0.01);
        $this->assertEqualsWithDelta(50.35, $r['g'], 0.01);
        $this->assertEqualsWithDelta(5034.57, $r['GT'], 0.01);
    }

    public function test_producto_2(): void
    {
        $r = CostoService::producto(125, 200, self::IT, 100, 3350, 0.35);
        $this->assertEqualsWithDelta(27180.01, $r['C'], 0.01);
        $this->assertEqualsWithDelta(135.90, $r['CU'], 0.01);
        $this->assertEqualsWithDelta(209.08, $r['PV'], 0.01);
        $this->assertEqualsWithDelta(73.18, $r['g'], 0.01);
        $this->assertEqualsWithDelta(14635.39, $r['GT'], 0.01);
    }

    public function test_producto_3(): void
    {
        $r = CostoService::producto(126, 2, self::IT, 100, 3350, 0.35);
        $this->assertEqualsWithDelta(273.97, $r['C'], 0.01);
        $this->assertEqualsWithDelta(136.99, $r['CU'], 0.01);
        $this->assertEqualsWithDelta(210.75, $r['PV'], 0.01);
        $this->assertEqualsWithDelta(73.76, $r['g'], 0.01);
        $this->assertEqualsWithDelta(147.52, $r['GT'], 0.01);
    }

    public function test_dolares(): void
    {
        $this->assertEqualsWithDelta(20.67, CostoService::precioUsd(143.84, 6.96), 0.01);
    }

    public function test_utilidad_de_orden(): void
    {
        $u = CostoService::utilidadOrden([
            ['precio' => 143.84, 'costo' => 93.50, 'cantidad' => 2],
            ['precio' => 210.75, 'costo' => 136.99, 'cantidad' => 1],
        ]);
        $this->assertEqualsWithDelta(174.44, $u, 0.01);
    }

    public function test_unidades_cero(): void
    {
        $this->expectException(DomainException::class);
        CostoService::producto(86, 0, self::IT, 100, 3350, 0.35);
    }

    public function test_inversion_total_cero(): void
    {
        $this->expectException(DomainException::class);
        CostoService::producto(86, 10, 0, 100, 3350, 0.35);
    }

    public function test_margen_uno(): void
    {
        $this->expectException(DomainException::class);
        CostoService::precioVenta(100, 1);
    }

    public function test_tipo_cambio_cero(): void
    {
        $this->expectException(DomainException::class);
        CostoService::precioUsd(100, 0);
    }
}
