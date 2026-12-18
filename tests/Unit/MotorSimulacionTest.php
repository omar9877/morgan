<?php

namespace Tests\Unit;

use App\Support\Simulacion\Aleatorio;
use App\Support\Simulacion\MotorSimulacion;
use PHPUnit\Framework\TestCase;

/**
 * Verificación del motor de simulación (mismas pruebas del informe de Simulación y Modelaje):
 * reproducibilidad, conservación de unidades, casos extremos, comparación con la teoría M/M/c
 * y reproducción de los resultados publicados del catálogo de ejemplo.
 */
class MotorSimulacionTest extends TestCase
{
    /** Catálogo de 6 productos del informe (costo de compra, 14 días de stock inicial). */
    private function catalogo(): array
    {
        $lam = [2.0, 1.25, 0.75, 0.5, 0.30, 0.15];
        $stock = [34, 21, 13, 9, 6, 3];
        $estrellas = [5, 4, 3, 3, 2, 1];
        $costo = [20, 35, 50, 86, 120, 180];
        $precio = [28, 49, 71, 122, 170, 254];

        $productos = [];
        foreach ($lam as $i => $l) {
            $productos[] = [
                'id' => $i + 1, 'nombre' => 'Producto ' . chr(65 + $i), 'costo' => $costo[$i], 'precio' => $precio[$i],
                'stock0' => $stock[$i], 'lam' => $l, 'estrellas' => $estrellas[$i], 'stock_min' => 5, 'dias_rep' => 4,
            ];
        }

        return $productos;
    }

    private function parametros(array $extra = []): array
    {
        return MotorSimulacion::parametros($extra + ['calentamiento' => 30, 'dias' => 150, 'replicas' => 300, 'semilla' => 2026]);
    }

    public function test_la_misma_semilla_da_el_mismo_resultado(): void
    {
        $motor = new MotorSimulacion();
        $a = $motor->experimento($this->catalogo(), $this->parametros(['replicas' => 20]));
        $b = $motor->experimento($this->catalogo(), $this->parametros(['replicas' => 20]));
        $c = $motor->experimento($this->catalogo(), $this->parametros(['replicas' => 20, 'semilla' => 99]));

        $this->assertSame($a['politicas'], $b['politicas']);
        $this->assertNotSame($a['politicas'], $c['politicas']);
    }

    public function test_aleatorio_uniforme_tiene_media_un_medio(): void
    {
        $r = new Aleatorio(1);
        $suma = 0.0;
        for ($i = 0; $i < 20000; $i++) {
            $u = $r->u();
            $this->assertGreaterThanOrEqual(0.0, $u);
            $this->assertLessThan(1.0, $u);
            $suma += $u;
        }
        $this->assertEqualsWithDelta(0.5, $suma / 20000, 0.01);
    }

    public function test_la_demanda_generada_coincide_con_la_teoria(): void
    {
        $motor = new MotorSimulacion();
        $p = $this->parametros(['calentamiento' => 0, 'dias' => 150]);
        $productos = $this->catalogo();
        $mMedio = MotorSimulacion::multiplicadorMedio($p);
        $suma = array_fill(0, count($productos), 0);
        $dias = 0;

        for ($r = 0; $r < 300; $r++) {
            $e = $motor->generarEntradas(new Aleatorio(500 + $r), $productos, $p);
            foreach ($e['D'] as $fila) {
                foreach ($fila as $i => $d) {
                    $suma[$i] += $d;
                }
                $dias++;
            }
        }

        foreach ($productos as $i => $prod) {
            $this->assertEqualsWithDelta($prod['lam'] * $mMedio, $suma[$i] / $dias, $prod['lam'] * $mMedio * 0.03, $prod['nombre']);
        }
    }

    public function test_las_unidades_se_conservan_en_las_tres_politicas(): void
    {
        $motor = new MotorSimulacion();
        $r = $motor->experimento($this->catalogo(), $this->parametros(['replicas' => 30]));

        $this->assertSame(0.0, (float) $r['verificacion']['balance_unidades_max_error']);
    }

    public function test_con_stock_enorme_y_sin_reponer_se_atiende_todo(): void
    {
        $motor = new MotorSimulacion();
        $p = $this->parametros(['calentamiento' => 0]);
        $productos = array_map(fn ($x) => ['stock0' => 1_000_000] + $x, $this->catalogo());
        $e = $motor->generarEntradas(new Aleatorio(3), $productos, $p);
        $r = $motor->simular($e, $productos, 'rop', $p, 7, false, true);

        $this->assertEqualsWithDelta(100.0, $r['total']['cumpl'], 1e-9);
        $this->assertSame(0, $r['total']['perd']);
    }

    public function test_sin_stock_y_sin_reponer_no_se_vende_nada(): void
    {
        $motor = new MotorSimulacion();
        $p = $this->parametros(['calentamiento' => 0]);
        $productos = array_map(fn ($x) => ['stock0' => 0] + $x, $this->catalogo());
        $e = $motor->generarEntradas(new Aleatorio(3), $productos, $p);
        $r = $motor->simular($e, $productos, 'rop', $p, 7, false, true);

        $this->assertEqualsWithDelta(0.0, $r['total']['cumpl'], 1e-9);
        $this->assertSame(0, $r['total']['vend']);
        $this->assertEquals(0.0, $r['total']['ingreso']);
    }

    public function test_las_politicas_se_comparan_con_la_misma_demanda(): void
    {
        $motor = new MotorSimulacion();
        $r = $motor->experimento($this->catalogo(), $this->parametros(['replicas' => 40]));

        $this->assertEquals($r['politicas']['manual']['dem'], $r['politicas']['rop']['dem']);
        $this->assertEquals($r['politicas']['manual']['dem'], $r['politicas']['rop_temprana']['dem']);
    }

    public function test_reproduce_los_resultados_del_informe(): void
    {
        $motor = new MotorSimulacion();
        $r = $motor->experimento($this->catalogo(), $this->parametros(['replicas' => 400]));
        $pol = $r['politicas'];

        // Informe: 91,96 % / 93,64 % / 98,10 % de cumplimiento
        $this->assertEqualsWithDelta(92.0, $pol['manual']['cumpl']['media'], 0.8);
        $this->assertEqualsWithDelta(93.7, $pol['rop']['cumpl']['media'], 0.8);
        $this->assertEqualsWithDelta(98.1, $pol['rop_temprana']['cumpl']['media'], 0.5);

        // Informe: 114 compras con la política manual frente a 57 con punto de reorden
        $this->assertEqualsWithDelta(114.0, $pol['manual']['ordenes']['media'], 3.0);
        $this->assertEqualsWithDelta(57.5, $pol['rop']['ordenes']['media'], 3.0);

        // La alerta temprana mejora la contribución neta y cuesta más capital inmovilizado
        $this->assertGreaterThan(0, $r['diferencias']['rop_temprana']['neto']['media']);
        $this->assertGreaterThan(0, $r['diferencias']['rop_temprana']['inv_v']['media']);
    }

    public function test_la_cola_coincide_con_la_teoria_mmc(): void
    {
        $motor = new MotorSimulacion();

        [$pw, $wq, $rho] = MotorSimulacion::teoriaMMc(10, 15, 1);          // M/M/1: 8 min de espera media
        $s = $motor->simularCola(1, 4.0, 30, 11, array_fill(0, 400, 10.0));
        $this->assertEqualsWithDelta($wq * 60, $s['espera_media']['media'], 0.6);
        $this->assertEqualsWithDelta($rho, $s['util']['media'], 0.02);

        [$pw, $wq, $rho] = MotorSimulacion::teoriaMMc(25, 15, 2);          // M/M/2: 9,09 min
        $s = $motor->simularCola(2, 4.0, 30, 12, array_fill(0, 400, 25.0));
        $this->assertEqualsWithDelta($wq * 60, $s['espera_media']['media'], 1.0);
    }

    public function test_un_segundo_atendedor_reduce_la_espera_tras_el_vivo(): void
    {
        $motor = new MotorSimulacion();
        $perfil = [20, 10, 5, 2.5];
        $uno = $motor->simularCola(1, 2.5, 1000, 5, $perfil);
        $dos = $motor->simularCola(2, 2.5, 1000, 5, $perfil);

        $this->assertEqualsWithDelta(3.7, $uno['espera_media']['media'], 0.5);   // informe: 3,7 min
        $this->assertEqualsWithDelta(0.28, $dos['espera_media']['media'], 0.1);  // informe: 0,28 min
        $this->assertLessThan($uno['espera_media']['media'], $dos['espera_media']['media']);
    }

    public function test_montecarlo_de_la_recuperacion_de_la_inversion(): void
    {
        $r = (new MotorSimulacion())->montecarlo([1400, 1560, 1900], [100, 250, 400], 50000, 3);

        $this->assertEqualsWithDelta(6.5, $r['mediana'], 0.2);   // informe: mediana de 6,5 meses
        $this->assertEqualsWithDelta(0.97, $r['p_12m'], 0.02);   // informe: 97 % en un año
        $this->assertSame(50000, array_sum($r['histograma']));
    }
}
