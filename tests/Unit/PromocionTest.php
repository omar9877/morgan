<?php

namespace Tests\Unit;

use App\Models\Promocion;
use PHPUnit\Framework\TestCase;

class PromocionTest extends TestCase
{
    public function test_porcentaje_conserva_los_centavos(): void
    {
        $p = (new Promocion)->forceFill(['tipo' => 'porcentaje', 'valor' => 10]);
        $this->assertEqualsWithDelta(128.57, $p->aplicar(142.86), 0.001);
    }

    public function test_monto_fijo_y_nunca_menor_a_cero(): void
    {
        $p = (new Promocion)->forceFill(['tipo' => 'monto', 'valor' => 500]);
        $this->assertSame(0.0, $p->aplicar(142.86));
    }
}
