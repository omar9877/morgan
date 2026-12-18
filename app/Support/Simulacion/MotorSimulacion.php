<?php

namespace App\Support\Simulacion;

/**
 * Motor de simulación (sin Laravel ni base de datos: recibe arreglos y devuelve arreglos).
 *
 *  Modelo A: inventario y ventas con demanda Poisson-Gamma, reposición con demora y pagos QR que pueden vencer.
 *  Modelo B: cola de atención de pedidos después de una transmisión en vivo (eventos discretos, c atendedores).
 *  Modelo C: Monte Carlo del período de recuperación de la inversión.
 *
 * Es la versión en PHP de los modelos del informe "Simulación y Modelaje" (Rider Zone). Todo es reproducible
 * con la semilla y las tres políticas se comparan con los mismos datos aleatorios (números aleatorios comunes).
 *
 * Nada de lo que hace este motor toca las ventas, el stock ni las finanzas reales.
 */
class MotorSimulacion
{
    public const POLITICAS = [
        'manual' => 'Manual (reponer lo vendido cada semana)',
        'rop' => 'Punto de reorden',
        'rop_temprana' => 'Punto de reorden con alerta temprana',
    ];

    public const DEFECTOS = [
        'dias' => 150,              // días medidos
        'calentamiento' => 0,       // días iniciales que no se miden
        'replicas' => 200,
        'semilla' => 2026,
        'p_vivo' => 3 / 7,          // probabilidad de que un día haya transmisión (3 por semana)
        'm_vivo' => 2.2,            // intensidad media de la demanda en día de vivo
        'k_gamma' => 4.0,           // forma de la gamma (variabilidad entre vivos)
        'm_normal' => 0.45,         // intensidad en día sin vivo
        'dias_seg' => 3,            // días de seguridad del punto de reorden
        'cobertura' => 14,          // días de venta que se compran en cada reposición
        'ventana_qr' => 1,          // días que se reserva el stock de un pago QR (24 h)
        'p_qr' => 0.35,             // proporción de unidades pagadas por QR
        'p_vence' => 0.12,          // proporción de reservas QR que nunca se confirma
        'k_pedir' => 20.0,          // costo fijo por compra de un producto
        'h_dia' => 0.0007,          // costo de mantener inventario por día (fracción del valor)
        'ventana_movil' => 30,      // días con los que se estima la venta diaria
        'escala_demanda' => 1.0,    // 1.5 = "¿y si se vende 50 % más?"
        'escala_reposicion' => 1.0, // 1.5 = "¿y si el proveedor tarda 50 % más?"
    ];

    /** Multiplicador medio de la demanda: mezcla de días con y sin transmisión. */
    public static function multiplicadorMedio(array $p): float
    {
        return $p['p_vivo'] * $p['m_vivo'] + (1 - $p['p_vivo']) * $p['m_normal'];
    }

    public static function parametros(array $dado = []): array
    {
        return array_replace(self::DEFECTOS, array_filter($dado, fn ($v) => $v !== null));
    }

    /* ======================================================================
     |  Modelo A: inventario y ventas
     | ==================================================================== */

    /**
     * Demanda y tiempos de reposición de UNA réplica (se reutilizan para todas las políticas).
     *
     * @param  array<int, array<string,mixed>>  $productos
     * @return array{vivo: bool[], mult: float[], D: int[][], off: int[][]}
     */
    public function generarEntradas(Aleatorio $rng, array $productos, array $p): array
    {
        $T = (int) $p['calentamiento'] + (int) $p['dias'];
        $vivo = $mult = $D = $off = [];

        for ($t = 0; $t < $T; $t++) {
            $vivo[$t] = $rng->u() < $p['p_vivo'];
            $mult[$t] = $vivo[$t] ? $rng->gamma($p['k_gamma'], $p['m_vivo'] / $p['k_gamma']) : $p['m_normal'];
            foreach ($productos as $i => $prod) {
                $media = $prod['lam'] * $p['escala_demanda'] * $mult[$t];
                $D[$t][$i] = $rng->poisson($media);

                $L = max(1.0, (float) $prod['dias_rep']);
                $lt = $rng->triangular($L / 2, $L, $L * 2) * $p['escala_reposicion'];
                $off[$t][$i] = max(1, (int) ceil($lt + $rng->u())); // + demora de reacción U(0,1)
            }
        }

        return compact('vivo', 'mult', 'D', 'off');
    }

    /**
     * Simula una réplica con una política.
     *
     * @param  string  $politica  manual | rop | rop_temprana
     * @param  bool  $detalle  guardar el detalle día por día (ventas, compras) para mostrarlo
     * @return array{por_producto: array, total: array, chk: float, detalle: ?array}
     */
    public function simular(array $entradas, array $productos, string $politica, array $p, int $semillaQr = 7, bool $detalle = false, bool $sinReposicion = false): array
    {
        $rng = new Aleatorio($semillaQr);
        $P = count($productos);
        $warm = (int) $p['calentamiento'];
        $dias = (int) $p['dias'];
        $T = $warm + $dias;
        $W = max(1, (int) $p['ventana_movil']);
        $vent = max(1, (int) $p['ventana_qr']);
        $mMedio = self::multiplicadorMedio($p);
        $larg = $T + $vent + 20;

        $stock = $pend = $arr = $rel = $hist = $sum7 = $sumW = [];
        $acc = [];
        foreach ($productos as $i => $prod) {
            $stock[$i] = (float) $prod['stock0'];
            $pend[$i] = false;
            $arr[$i] = array_fill(0, $larg, 0.0);
            $rel[$i] = array_fill(0, $larg, 0.0);
            $previo = $prod['lam'] * $p['escala_demanda'] * $mMedio;       // historial previo = demanda media
            $hist[$i] = array_fill(0, max($W, 7), $previo);
            $sum7[$i] = 7 * $previo;
            $sumW[$i] = $W * $previo;
            $acc[$i] = ['dem' => 0, 'perd' => 0, 'res' => 0, 'exp' => 0, 'vend' => 0, 'ordenes' => 0, 'inv_u' => 0.0, 'inv_v' => 0.0,
                'llegado' => 0.0, 'liberado' => 0.0, 'reservado' => 0.0];
        }
        $H0 = max($W, 7);

        $filasVentas = $filasCompras = $filasDias = [];

        for ($t = 0; $t < $T; $t++) {
            $medido = $t >= $warm;
            $dDem = $dVend = $dPerd = 0;
            $dIngreso = $dCosto = 0.0;
            $dInv = 0.0;

            foreach ($productos as $i => $prod) {
                $a = $arr[$i][$t];
                $r_ = $rel[$i][$t];
                $stock[$i] += $a + $r_;
                $acc[$i]['llegado'] += $a;
                $acc[$i]['liberado'] += $r_;
                if ($a > 0) {
                    $pend[$i] = false;
                }

                $d = (int) $entradas['D'][$t][$i];
                $res = (int) min($d, $stock[$i]);
                $qr = $rng->binomial($res, $p['p_qr']);
                $ex = $rng->binomial($qr, $p['p_vence']);
                $stock[$i] -= $res;
                $acc[$i]['reservado'] += $res;
                if ($t + $vent < $larg) {
                    $rel[$i][$t + $vent] += $ex;
                }
                $v = $res - $ex;

                // historial de ventas confirmadas (ventana móvil de $W días y de 7 días)
                $hist[$i][] = $v;
                $n = count($hist[$i]);
                $sumW[$i] += $v - $hist[$i][$n - 1 - $W];
                $sum7[$i] += $v - $hist[$i][$n - 1 - 7];

                if ($medido) {
                    $acc[$i]['dem'] += $d;
                    $acc[$i]['perd'] += $d - $res;
                    $acc[$i]['res'] += $res;
                    $acc[$i]['exp'] += $ex;
                    $acc[$i]['vend'] += $v;
                    $acc[$i]['inv_u'] += $stock[$i];
                    $acc[$i]['inv_v'] += $stock[$i] * $prod['costo'];
                }

                if ($detalle) {
                    $filasVentas[] = [
                        'dia' => $t - $warm + 1, 'idx' => $i, 'demanda' => $d, 'vendidas' => $v,
                        'perdidas' => $d - $res, 'qr_vencidas' => $ex, 'stock_final' => (int) round($stock[$i]),
                        'ingreso' => round($v * $prod['precio'], 2), 'costo' => round($v * $prod['costo'], 2),
                        'calentamiento' => ! $medido,
                    ];
                    $dDem += $d;
                    $dVend += $v;
                    $dPerd += $d - $res;
                    $dIngreso += $v * $prod['precio'];
                    $dCosto += $v * $prod['costo'];
                    $dInv += $stock[$i] * $prod['costo'];
                }

                // ---- reposición al cierre del día ----
                if ($sinReposicion) {
                    continue;
                }

                if ($politica === 'manual') {
                    if ($t % 7 === 6) {
                        $q = (int) round($sum7[$i]);
                        if ($q > 0) {
                            $llega = $t + $entradas['off'][$t][$i];
                            if ($llega < $larg) {
                                $arr[$i][$llega] += $q;
                            }
                            if ($medido) {
                                $acc[$i]['ordenes']++;
                            }
                            if ($detalle) {
                                $filasCompras[] = ['idx' => $i, 'dia_pedido' => $t - $warm + 1, 'dia_llegada' => $llega - $warm + 1, 'cantidad' => $q];
                            }
                        }
                    }

                    continue;
                }

                $dhat = $sumW[$i] / $W;
                $rop = max((float) $prod['stock_min'], $dhat * ($prod['dias_rep'] + $p['dias_seg']));
                $umbral = ($politica === 'rop_temprana' && $prod['estrellas'] >= 4) ? 2 * $rop : $rop;

                if ($stock[$i] <= $umbral && ! $pend[$i]) {
                    $q = (int) max(1, ceil($dhat * $p['cobertura']));
                    $llega = $t + $entradas['off'][$t][$i];
                    if ($llega < $larg) {
                        $arr[$i][$llega] += $q;
                    }
                    $pend[$i] = true;
                    if ($medido) {
                        $acc[$i]['ordenes']++;
                    }
                    if ($detalle) {
                        $filasCompras[] = ['idx' => $i, 'dia_pedido' => $t - $warm + 1, 'dia_llegada' => $llega - $warm + 1, 'cantidad' => $q];
                    }
                }
            }

            if ($detalle) {
                $filasDias[] = [
                    'dia' => $t - $warm + 1, 'vivo' => $entradas['vivo'][$t], 'multiplicador' => round($entradas['mult'][$t], 3),
                    'demanda' => $dDem, 'vendidas' => $dVend, 'perdidas' => $dPerd,
                    'ingreso' => round($dIngreso, 2), 'costo' => round($dCosto, 2), 'valor_inventario' => round($dInv, 2),
                    'calentamiento' => ! $medido,
                ];
            }
        }

        // ---- métricas ----
        $porProducto = [];
        $chk = 0.0;
        $tot = ['dem' => 0, 'perd' => 0, 'vend' => 0, 'exp' => 0, 'ordenes' => 0, 'ingreso' => 0.0, 'mb' => 0.0, 'perdida_mb' => 0.0,
            'c_pedir' => 0.0, 'c_mant' => 0.0, 'neto' => 0.0, 'inv_v' => 0.0, 'inv_u' => 0.0];

        foreach ($productos as $i => $prod) {
            $a = $acc[$i];
            $ingreso = $a['vend'] * $prod['precio'];
            $mb = $ingreso - $a['vend'] * $prod['costo'];
            $cPedir = $a['ordenes'] * $p['k_pedir'];
            $cMant = $p['h_dia'] * $a['inv_v'];
            $m = [
                'dem' => $a['dem'], 'perd' => $a['perd'], 'vend' => $a['vend'], 'exp' => $a['exp'], 'ordenes' => $a['ordenes'],
                'ingreso' => $ingreso, 'mb' => $mb, 'c_pedir' => $cPedir, 'c_mant' => $cMant, 'neto' => $mb - $cPedir - $cMant,
                'perdida_mb' => $a['perd'] * ($prod['precio'] - $prod['costo']),
                'inv_u' => $a['inv_u'] / max(1, $dias), 'inv_v' => $a['inv_v'] / max(1, $dias),
                'cumpl' => $a['dem'] > 0 ? 100 * (1 - $a['perd'] / $a['dem']) : 100.0,
            ];
            $porProducto[$i] = $m;
            foreach (['dem', 'perd', 'vend', 'exp', 'ordenes', 'ingreso', 'mb', 'perdida_mb', 'c_pedir', 'c_mant', 'neto', 'inv_v', 'inv_u'] as $k) {
                $tot[$k] += $m[$k];
            }
            $esperado = $prod['stock0'] + $a['llegado'] + $a['liberado'] - $a['reservado'];
            $chk = max($chk, abs($stock[$i] - $esperado));
        }
        $tot['cumpl'] = $tot['dem'] > 0 ? 100 * (1 - $tot['perd'] / $tot['dem']) : 100.0;

        return [
            'por_producto' => $porProducto,
            'total' => $tot,
            'chk' => $chk,
            'detalle' => $detalle ? ['ventas' => $filasVentas, 'compras' => $filasCompras, 'dias' => $filasDias] : null,
        ];
    }

    /**
     * Experimento completo: R réplicas × 3 políticas con los mismos datos aleatorios.
     *
     * @return array{politicas: array, diferencias: array, por_producto: array, detalle: ?array, parametros: array}
     */
    public function experimento(array $productos, array $dado = [], string $politicaDetalle = 'rop_temprana'): array
    {
        $p = self::parametros($dado);
        $R = max(1, (int) $p['replicas']);
        $pols = array_keys(self::POLITICAS);

        $porRep = array_fill_keys($pols, []);
        $porProd = [];
        foreach ($pols as $pol) {
            foreach ($productos as $i => $_) {
                $porProd[$pol][$i] = ['cumpl' => 0.0, 'perd' => 0.0, 'vend' => 0.0, 'neto' => 0.0, 'inv_v' => 0.0, 'ordenes' => 0.0];
            }
        }
        $detalle = null;
        $chkMax = 0.0;

        for ($r = 0; $r < $R; $r++) {
            $rng = new Aleatorio((int) $p['semilla'] + $r * 7919);
            $entradas = $this->generarEntradas($rng, $productos, $p);

            foreach ($pols as $pol) {
                $quiere = ($r === 0 && $pol === $politicaDetalle);
                $res = $this->simular($entradas, $productos, $pol, $p, (int) $p['semilla'] + 7 + $r * 31, $quiere);
                $porRep[$pol][] = $res['total'];
                $chkMax = max($chkMax, $res['chk']);
                foreach ($res['por_producto'] as $i => $m) {
                    foreach ($porProd[$pol][$i] as $k => $_) {
                        $porProd[$pol][$i][$k] += $m[$k] / $R;
                    }
                }
                if ($quiere) {
                    $detalle = $res['detalle'];
                }
            }
        }

        // Resumen por política con IC de 95 %
        $medidas = ['cumpl', 'perd', 'perdida_mb', 'ingreso', 'mb', 'ordenes', 'inv_v', 'neto', 'dem'];
        $politicas = [];
        foreach ($pols as $pol) {
            foreach ($medidas as $k) {
                $politicas[$pol][$k] = self::ic(array_column($porRep[$pol], $k));
            }
        }

        // Diferencias por pares respecto de la política manual
        $dif = [];
        foreach (['rop', 'rop_temprana'] as $pol) {
            foreach (['cumpl', 'neto', 'inv_v'] as $k) {
                $d = [];
                for ($r = 0; $r < $R; $r++) {
                    $d[] = $porRep[$pol][$r][$k] - $porRep['manual'][$r][$k];
                }
                $dif[$pol][$k] = self::ic($d);
            }
        }

        return [
            'politicas' => $politicas,
            'diferencias' => $dif,
            'por_producto' => $porProd,
            'detalle' => $detalle,
            'parametros' => $p,
            'verificacion' => ['balance_unidades_max_error' => $chkMax],
        ];
    }

    /* ======================================================================
     |  Modelo B: cola de atención tras una transmisión
     | ==================================================================== */

    /**
     * @param  float[]  $perfil  pedidos por hora en las horas siguientes al cierre del vivo
     * @return array<string,mixed>
     */
    public function simularCola(int $atendedores, float $servicioMin, int $reps, int $semilla, array $perfil): array
    {
        $horas = count($perfil);
        $espMedia = $p10 = $espMax = $despeje = $util = $nPed = [];
        $todas = [];

        for ($r = 0; $r < $reps; $r++) {
            $rng = new Aleatorio($semilla + $r * 104729);
            $llegadas = [];
            foreach ($perfil as $h => $lam) {
                $n = $rng->poisson($lam);
                for ($j = 0; $j < $n; $j++) {
                    $llegadas[] = $h + $rng->u();
                }
            }
            sort($llegadas);
            $base = [];
            foreach ($llegadas as $_) {
                $base[] = $rng->exponencial(1.0);
            }

            $libre = array_fill(0, $atendedores, 0.0);
            $esperas = [];
            $suma = 0.0;
            foreach ($llegadas as $k => $a) {
                $m = array_keys($libre, min($libre))[0];
                $ini = max($a, $libre[$m]);
                $s = $base[$k] * $servicioMin / 60;
                $esperas[] = ($ini - $a) * 60;
                $libre[$m] = $ini + $s;
                $suma += $s;
            }

            $n = count($esperas);
            $fin = $n ? max($libre) : 0.0;
            $espMedia[] = $n ? array_sum($esperas) / $n : 0.0;
            $p10[] = $n ? 100 * count(array_filter($esperas, fn ($w) => $w > 10)) / $n : 0.0;
            $espMax[] = $n ? max($esperas) : 0.0;
            $despeje[] = max(0.0, $fin - $horas) * 60;
            $util[] = $fin > 0 ? $suma / ($atendedores * $fin) : 0.0;
            $nPed[] = $n;
            array_push($todas, ...$esperas);
        }

        sort($todas);
        $p90 = $todas ? $todas[(int) floor(0.9 * (count($todas) - 1))] : 0.0;

        return [
            'atendedores' => $atendedores, 'servicio_min' => $servicioMin,
            'espera_media' => self::ic($espMedia), 'p_mas10' => self::ic($p10), 'espera_max' => self::ic($espMax),
            'despeje' => self::ic($despeje), 'util' => self::ic($util),
            'pedidos' => array_sum($nPed) / max(1, count($nPed)), 'p90' => $p90,
        ];
    }

    /** Fórmulas M/M/c (estado estable) para verificar el simulador. @return array{0:float,1:float,2:float} [P(esperar), espera media en horas, utilización] */
    public static function teoriaMMc(float $lam, float $mu, int $c): array
    {
        $a = $lam / $mu;
        $rho = $a / $c;
        $s = 0.0;
        for ($k = 0; $k < $c; $k++) {
            $s += $a ** $k / self::factorial($k);
        }
        $top = $a ** $c / self::factorial($c) / (1 - $rho);
        $pw = $top / ($s + $top);

        return [$pw, $pw / ($c * $mu - $lam), $rho];
    }

    private static function factorial(int $n): float
    {
        return $n <= 1 ? 1.0 : $n * self::factorial($n - 1);
    }

    /* ======================================================================
     |  Modelo C: riesgo económico (Monte Carlo)
     | ==================================================================== */

    /**
     * Período de recuperación = inversión / beneficio mensual, con ambos inciertos (triangulares).
     *
     * @param  float[]  $inversion  [mín, moda, máx]
     * @param  float[]  $beneficio  [mín, moda, máx] por mes
     */
    public function montecarlo(array $inversion, array $beneficio, int $n, int $semilla): array
    {
        $rng = new Aleatorio($semilla);
        $pb = [];
        $roi = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $inv = $rng->triangular(...$inversion);
            $ben = max(1e-9, $rng->triangular(...$beneficio));
            $pb[] = $inv / $ben;
            $roi += (12 * $ben - $inv) / $inv * 100;
        }
        sort($pb);
        $q = fn (float $f) => $pb[(int) floor($f * ($n - 1))];

        $histograma = array_fill(0, 25, 0);          // 0-1, 1-2, ... 23-24, 24+
        foreach ($pb as $v) {
            $histograma[min(24, (int) floor($v))]++;
        }

        return [
            'media' => array_sum($pb) / $n, 'mediana' => $q(0.5), 'p10' => $q(0.10), 'p90' => $q(0.90),
            'p_6m' => count(array_filter($pb, fn ($v) => $v <= 6)) / $n,
            'p_12m' => count(array_filter($pb, fn ($v) => $v <= 12)) / $n,
            'roi_12m_medio' => $roi / $n,
            'histograma' => $histograma,
            'iteraciones' => $n,
        ];
    }

    /* ======================================================================
     |  Estadística
     | ==================================================================== */

    /** @return array{media: float, ic: float, sd: float} media y semiamplitud del IC de 95 % (t de Student). */
    public static function ic(array $x): array
    {
        $n = count($x);
        if ($n === 0) {
            return ['media' => 0.0, 'ic' => 0.0, 'sd' => 0.0];
        }
        $media = array_sum($x) / $n;
        if ($n < 2) {
            return ['media' => $media, 'ic' => 0.0, 'sd' => 0.0];
        }
        $ss = 0.0;
        foreach ($x as $v) {
            $ss += ($v - $media) ** 2;
        }
        $sd = sqrt($ss / ($n - 1));

        return ['media' => $media, 'ic' => self::tCritico($n - 1) * $sd / sqrt($n), 'sd' => $sd];
    }

    /** Cuantil 0,975 de la t de Student (aproximación de Cornish-Fisher). */
    public static function tCritico(int $gl): float
    {
        $z = 1.959964;

        return $z + ($z ** 3 + $z) / (4 * $gl) + (5 * $z ** 5 + 16 * $z ** 3 + 3 * $z) / (96 * $gl ** 2);
    }
}
