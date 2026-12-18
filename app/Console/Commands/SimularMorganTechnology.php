<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Simulación y Modelaje - Morgan Technology.
 *
 * Ejecuta en memoria (sin tocar la base de datos) tres modelos de simulación:
 *   A) inventario y ventas con demanda aleatoria ligada a las transmisiones en vivo
 *   B) cola de atención posterior a una transmisión (M(t)/M/c)
 *   C) Monte Carlo del período de recuperación de la inversión
 *
 * Las reglas replican las de los servicios reales del sistema:
 *   - Producto::puntoReorden()      = max(stock_minimo, ceil(venta_diaria * (dias_reposicion + 3)))
 *   - AlertaService 'alta_demanda'  = estrellas >= 4 y stock <= 2 * punto de reorden
 *   - MetricasService               = venta_diaria = ventas de los últimos 30 días / 30
 *   - Reserva de stock del pago QR  = 24 horas (VentaService::vencerPendientes)
 *
 * Uso:   php artisan simular:morgan
 *        php artisan simular:morgan --reps=2000 --completo
 * Todos los parámetros marcados SUPUESTO deben reemplazarse por mediciones reales.
 */
class SimularMorganTechnology extends Command
{
    protected $signature = 'simular:morgan
                            {--reps=1000 : Réplicas independientes del Modelo A}
                            {--semilla=2026 : Semilla del generador (resultados reproducibles)}
                            {--cobertura=14 : Días de venta que cubre cada compra sugerida}
                            {--completo : Incluye los experimentos de sensibilidad (más lento)}';

    protected $description = 'Simulación Monte Carlo y de eventos discretos del inventario, la atención y el riesgo económico de Morgan Technology';

    // ---------------- PARÁMETROS ----------------
    private const T_CALENT = 30;          // días de calentamiento (no se miden)
    private const T_MED = 150;            // días medidos
    private const FACTOR_GASTOS = 0.087201;   // 0,2528 % viaje + 8,4673 % fijos (del sistema)
    private const GANANCIA = 0.30;        // ganancia global (del sistema)
    private const P_VIVO = 3 / 7;         // SUPUESTO: 3 transmisiones por semana
    private const M_VIVO = 2.2;           // SUPUESTO: multiplicador medio en día de transmisión (gamma, forma 4)
    private const M_NORMAL = 0.45;        // SUPUESTO: multiplicador en día sin transmisión
    private const LT = [2, 4, 8];         // SUPUESTO: tiempo de reposición triangular (días)
    private const L_REP = 4;              // días de reposición usados en el punto de reorden
    private const STOCK_MIN = 5;          // SUPUESTO
    private const VENTANA_MOVIL = 30;     // días para estimar la venta diaria (del sistema)
    private const P_QR = 0.35;            // SUPUESTO: unidades pagadas por QR
    private const P_VENCE = 0.12;         // SUPUESTO: unidades QR que nunca se confirman
    private const K_PEDIR = 20.0;         // SUPUESTO: Bs por compra de un producto
    private const H_DIA = 0.0007;         // SUPUESTO: costo de mantener, por día, sobre el valor del inventario
    private const LAM_PERFIL = [20, 10, 5, 2.5];   // SUPUESTO: pedidos/hora tras el vivo (horas 1 a 4)

    // nombre, costo de compra (Bs), tasa base (unid./día), estrellas
    private const PRODUCTOS = [
        ['Producto A', 20, 2.00, 5],
        ['Producto B', 35, 1.25, 4],
        ['Producto C', 50, 0.75, 3],
        ['Producto D', 86, 0.50, 3],
        ['Producto E', 120, 0.30, 2],
        ['Producto F', 180, 0.15, 1],
    ];

    private int $T;
    private int $cobertura = 14;
    private float $mMedio;
    private array $s0 = [];
    private array $precio = [];

    // ---------------- COMANDO ----------------
    public function handle(): int
    {
        $reps = max(50, (int) $this->option('reps'));
        $semilla = (int) $this->option('semilla');
        $this->cobertura = max(1, (int) $this->option('cobertura'));
        $completo = (bool) $this->option('completo');

        mt_srand($semilla);
        $this->T = self::T_CALENT + self::T_MED;
        $this->mMedio = self::P_VIVO * self::M_VIVO + (1 - self::P_VIVO) * self::M_NORMAL;
        foreach (self::PRODUCTOS as $i => $p) {
            $this->s0[$i] = (float) ceil($this->cobertura * $p[2] * $this->mMedio);
            $this->precio[$i] = round($p[1] * (1 + self::FACTOR_GASTOS) * (1 + self::GANANCIA));
        }

        $res = ['parametros' => ['reps' => $reps, 'semilla' => $semilla, 'cobertura' => $this->cobertura]];
        $this->info("== SIMULACIÓN MORGAN TECHNOLOGY  (réplicas: {$reps}, semilla: {$semilla}, cobertura: {$this->cobertura} días) ==");

        // ---------- Verificación del Modelo B contra la teoría ----------
        $this->line('');
        $this->info('VERIFICACIÓN: cola simulada frente a la fórmula M/M/c');
        $filas = [];
        foreach ([[10, 15, 1], [25, 15, 2]] as [$lam, $mu, $c]) {
            [$pw, $wq] = $this->teoriaMmc($lam, $mu, $c);
            $sim = $this->colaEstacionaria($lam, $mu, $c);
            $filas[] = ["λ={$lam}/h μ={$mu}/h c={$c}", $this->f($wq * 60, 2), $this->f($sim[0], 2) . ' ± ' . $this->f($sim[1], 2)];
        }
        $this->table(['Caso', 'Espera teórica (min)', 'Espera simulada (min)'], $filas);

        // ---------- Modelo A ----------
        $this->line('');
        $this->info('MODELO A - Experimento 1: políticas de reposición (150 días medidos)');
        $cfg1 = [
            'manual' => ['politica' => 'manual', 'ds' => 3, 'ventana' => 1],
            'rop' => ['politica' => 'rop', 'ds' => 3, 'ventana' => 1],
            'rop_temprana' => ['politica' => 'rop_temprana', 'ds' => 3, 'ventana' => 1],
        ];
        $r1 = $this->correrA($reps, $cfg1, 1.0);
        $this->tablaPoliticas($r1);
        $res['e1'] = $this->resumirA($r1);

        if ($completo) {
            $this->line('');
            $this->info('MODELO A - Experimento 2: días de seguridad');
            $cfg2 = [];
            foreach ([0, 1, 2, 3, 4, 5, 7] as $d) {
                $cfg2["rop_$d"] = ['politica' => 'rop', 'ds' => $d, 'ventana' => 1];
                $cfg2["rt_$d"] = ['politica' => 'rop_temprana', 'ds' => $d, 'ventana' => 1];
            }
            $r2 = $this->correrA($reps, $cfg2, 1.0);
            $filas = [];
            foreach ([0, 1, 2, 3, 4, 5, 7] as $d) {
                $filas[] = [$d,
                    $this->f($this->media($r2["rop_$d"]['cumpl']), 2), $this->f($this->media($r2["rop_$d"]['inv_v']), 0), $this->f($this->media($r2["rop_$d"]['neto']), 0),
                    $this->f($this->media($r2["rt_$d"]['cumpl']), 2), $this->f($this->media($r2["rt_$d"]['inv_v']), 0), $this->f($this->media($r2["rt_$d"]['neto']), 0)];
            }
            $this->table(['Días seg.', 'ROP cumpl.%', 'ROP inv.Bs', 'ROP contrib.Bs', 'ROP+ cumpl.%', 'ROP+ inv.Bs', 'ROP+ contrib.Bs'], $filas);
            $res['e2'] = $this->resumirA($r2);

            $this->line('');
            $this->info('MODELO A - Experimento 3: ventana de reserva del pago QR (política ROP+)');
            $cfg3 = [];
            foreach ([1, 2, 3] as $v) {
                $cfg3["v$v"] = ['politica' => 'rop_temprana', 'ds' => 3, 'ventana' => $v];
            }
            $r3 = $this->correrA($reps, $cfg3, 1.0);
            $filas = [];
            foreach ([1, 2, 3] as $v) {
                $filas[] = ["{$v} día(s)", $this->fmtIc($this->ic($r3["v$v"]['cumpl']), 2), $this->fmtIc($this->ic($r3["v$v"]['neto']), 0)];
            }
            $this->table(['Ventana', 'Cumplimiento %', 'Contribución neta Bs'], $filas);
            $res['e3'] = $this->resumirA($r3);

            $this->line('');
            $this->info('MODELO A - Experimento 3b: tiempo de reposición 50 % mayor');
            $r3b = $this->correrA($reps, $cfg1, 1.5);
            $this->tablaPoliticas($r3b);
            $res['e3b'] = $this->resumirA($r3b);
        }

        // ---------- Modelo B ----------
        $this->line('');
        $this->info('MODELO B - Experimento 4: atención posterior a la transmisión (5.000 transmisiones)');
        $r4 = $this->correrCola(5000);
        $nombres = ['A' => 'A: manual, 1 atendedor (5 min)', 'B' => 'B: con sistema, 1 atendedor (2,5 min)', 'C' => 'C: con sistema, 2 atendedores (2,5 min)'];
        $filas = [];
        foreach ($r4 as $k => $m) {
            $filas[] = [$nombres[$k], $this->fmtIc($this->ic($m['espera']), 2), $this->fmtIc($this->ic($m['p10']), 1), $this->fmtIc($this->ic($m['max']), 1), $this->fmtIc($this->ic($m['util']), 2)];
        }
        $this->table(['Escenario', 'Espera media (min)', '% que espera >10 min', 'Espera máx. (min)', 'Utilización'], $filas);
        $res['e4'] = array_map(fn ($m) => array_map(fn ($v) => $this->ic($v), $m), $r4);

        // ---------- Modelo C ----------
        $this->line('');
        $this->info('MODELO C - Experimento 5: riesgo económico del proyecto (100.000 iteraciones)');
        $c = $this->montecarloPayback(100000);
        $this->table(['Medida', 'Valor'], [
            ['Período de recuperación: media / mediana (meses)', $this->f($c['pb_media'], 1) . ' / ' . $this->f($c['pb_med'], 1)],
            ['Período de recuperación: percentil 5 y 95 (meses)', $this->f($c['pb_p5'], 1) . ' y ' . $this->f($c['pb_p95'], 1)],
            ['P(recuperar en 6 meses o menos)', $this->f($c['p6'], 1) . ' %'],
            ['P(recuperar en 12 meses o menos)', $this->f($c['p12'], 1) . ' %'],
            ['Retorno del primer año: media', $this->f($c['roi_media'], 0) . ' %'],
            ['P(retorno negativo en el primer año)', $this->f($c['p_roi_neg'], 1) . ' %'],
        ]);
        $res['e5'] = $c;

        $dir = storage_path('app/simulacion');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir . '/resultados.json', json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->line('');
        $this->info('Resultados guardados en storage/app/simulacion/resultados.json');

        return self::SUCCESS;
    }

    // ---------------- GENERADORES ALEATORIOS ----------------
    private function u(): float
    {
        return (mt_rand() + 0.5) / (mt_getrandmax() + 1.0);
    }

    private function expo(float $media): float
    {
        return -$media * log($this->u());
    }

    private function gamma4(float $media): float
    {
        // Gamma de forma 4 = suma de 4 exponenciales (Erlang)
        $s = 0.0;
        for ($i = 0; $i < 4; $i++) {
            $s += $this->expo($media / 4);
        }

        return $s;
    }

    private function poisson(float $media): int
    {
        if ($media <= 0) {
            return 0;
        }
        if ($media > 30) {
            return $this->poisson($media / 2) + $this->poisson($media / 2);
        }
        $l = exp(-$media);
        $k = 0;
        $p = 1.0;
        do {
            $k++;
            $p *= $this->u();
        } while ($p > $l);

        return $k - 1;
    }

    private function binomial(int $n, float $p): int
    {
        $k = 0;
        for ($i = 0; $i < $n; $i++) {
            if ($this->u() < $p) {
                $k++;
            }
        }

        return $k;
    }

    private function triangular(float $a, float $c, float $b): float
    {
        $u = $this->u();
        $f = ($c - $a) / ($b - $a);

        return $u < $f ? $a + sqrt($u * ($b - $a) * ($c - $a)) : $b - sqrt((1 - $u) * ($b - $a) * ($b - $c));
    }

    // ---------------- ESTADÍSTICA ----------------
    private function media(array $x): float
    {
        return array_sum($x) / max(1, count($x));
    }

    /** @return array{0: float, 1: float} media y semiamplitud del IC de 95 % */
    private function ic(array $x): array
    {
        $n = count($x);
        $m = $this->media($x);
        if ($n < 2) {
            return [$m, 0.0];
        }
        $v = 0.0;
        foreach ($x as $xi) {
            $v += ($xi - $m) ** 2;
        }

        return [$m, 1.96 * sqrt($v / ($n - 1)) / sqrt($n)];
    }

    private function percentil(array $x, float $p): float
    {
        sort($x);
        $pos = ($p / 100) * (count($x) - 1);
        $lo = (int) floor($pos);
        $hi = (int) ceil($pos);

        return $x[$lo] + ($x[$hi] - $x[$lo]) * ($pos - $lo);
    }

    private function f(float $x, int $d = 2): string
    {
        return number_format($x, $d, ',', '.');
    }

    private function fmtIc(array $ic, int $d = 2): string
    {
        return $this->f($ic[0], $d) . ' ± ' . $this->f($ic[1], $d);
    }

    // ---------------- MODELO A ----------------
    /** Genera la demanda y los tiempos de reposición de una réplica (se reutilizan en todas las políticas). */
    private function generarEntradas(float $ltEscala): array
    {
        $np = count(self::PRODUCTOS);
        $D = [];
        $off = [];
        for ($t = 0; $t < $this->T; $t++) {
            $vivo = $this->u() < self::P_VIVO;
            $mult = $vivo ? $this->gamma4(self::M_VIVO) : self::M_NORMAL;
            for ($p = 0; $p < $np; $p++) {
                $D[$t][$p] = $this->poisson(self::PRODUCTOS[$p][2] * $mult);
                $lt = $this->triangular(self::LT[0], self::LT[1], self::LT[2]) * $ltEscala;
                $off[$t][$p] = (int) ceil($lt + $this->u());
            }
        }

        return [$D, $off];
    }

    /** Corre una réplica con una política y devuelve las métricas por producto. */
    private function replica(array $D, array $off, string $politica, int $ds, int $ventana): array
    {
        $np = count(self::PRODUCTOS);
        $T = $this->T;
        $H0 = self::VENTANA_MOVIL;
        $stock = $this->s0;
        $pend = array_fill(0, $np, false);
        $arr = [];
        $rel = [];
        $hist = [];
        for ($p = 0; $p < $np; $p++) {
            $arr[$p] = array_fill(0, $T + 15, 0.0);
            $rel[$p] = array_fill(0, $T + 15, 0.0);
            $hist[$p] = array_fill(0, $T + $H0, 0.0);
            for ($i = 0; $i < $H0; $i++) {
                $hist[$p][$i] = self::PRODUCTOS[$p][2] * $this->mMedio;   // historial previo = demanda media
            }
        }
        $dem = $perd = $vend = $ord = $invV = array_fill(0, $np, 0.0);

        for ($t = 0; $t < $T; $t++) {
            for ($p = 0; $p < $np; $p++) {
                $a = $arr[$p][$t];
                $stock[$p] += $a + $rel[$p][$t];
                if ($a > 0) {
                    $pend[$p] = false;
                }
                $d = (float) $D[$t][$p];
                $res = min($d, $stock[$p]);
                $qr = $this->binomial((int) $res, self::P_QR);
                $ex = (float) $this->binomial($qr, self::P_VENCE);
                $stock[$p] -= $res;
                $rel[$p][$t + $ventana] += $ex;
                $v = $res - $ex;
                $hist[$p][$t + $H0] = $v;
                if ($t >= self::T_CALENT) {
                    $dem[$p] += $d;
                    $perd[$p] += $d - $res;
                    $vend[$p] += $v;
                    $invV[$p] += $stock[$p] * self::PRODUCTOS[$p][1];
                }
                // ---- reposición al cierre del día ----
                if ($politica === 'manual') {
                    if ($t % 7 === 6) {
                        $q = 0.0;
                        for ($i = $t + $H0 - 6; $i <= $t + $H0; $i++) {
                            $q += $hist[$p][$i];
                        }
                        if ($q > 0) {
                            $arr[$p][$t + $off[$t][$p]] += $q;
                            if ($t >= self::T_CALENT) {
                                $ord[$p]++;
                            }
                        }
                    }
                } else {
                    $s = 0.0;
                    for ($i = $t + $H0 - self::VENTANA_MOVIL + 1; $i <= $t + $H0; $i++) {
                        $s += $hist[$p][$i];
                    }
                    $dhat = $s / self::VENTANA_MOVIL;
                    $rop = max(self::STOCK_MIN, $dhat * (self::L_REP + $ds));
                    $umbral = ($politica === 'rop_temprana' && self::PRODUCTOS[$p][3] >= 4) ? 2 * $rop : $rop;
                    if ($stock[$p] <= $umbral && ! $pend[$p]) {
                        $arr[$p][$t + $off[$t][$p]] += max(1.0, ceil($dhat * $this->cobertura));
                        $pend[$p] = true;
                        if ($t >= self::T_CALENT) {
                            $ord[$p]++;
                        }
                    }
                }
            }
        }

        return compact('dem', 'perd', 'vend', 'ord', 'invV');
    }

    /** Resume una réplica en las medidas de desempeño del informe. */
    private function medidas(array $r): array
    {
        $np = count(self::PRODUCTOS);
        $dem = $perd = $ing = $mb = $ordenes = $invV = $invVsum = $perdMb = 0.0;
        for ($p = 0; $p < $np; $p++) {
            $costo = self::PRODUCTOS[$p][1];
            $dem += $r['dem'][$p];
            $perd += $r['perd'][$p];
            $ing += $r['vend'][$p] * $this->precio[$p];
            $mb += $r['vend'][$p] * ($this->precio[$p] - $costo);
            $ordenes += $r['ord'][$p];
            $invVsum += $r['invV'][$p];
            $perdMb += $r['perd'][$p] * ($this->precio[$p] - $costo);
        }
        $neto = $mb - $ordenes * self::K_PEDIR - self::H_DIA * $invVsum;

        return ['cumpl' => 100 * (1 - $perd / max(1.0, $dem)), 'perdidas' => $perd, 'perdida_mb' => $perdMb, 'ingreso' => $ing,
            'mb' => $mb, 'ordenes' => $ordenes, 'inv_v' => $invVsum / self::T_MED, 'neto' => $neto];
    }

    /** Corre todas las configuraciones sobre la misma demanda (números aleatorios comunes). */
    private function correrA(int $reps, array $configs, float $ltEscala): array
    {
        $out = [];
        foreach ($configs as $k => $_) {
            $out[$k] = [];
        }
        for ($i = 0; $i < $reps; $i++) {
            [$D, $off] = $this->generarEntradas($ltEscala);
            foreach ($configs as $k => $c) {
                $m = $this->medidas($this->replica($D, $off, $c['politica'], $c['ds'], $c['ventana']));
                foreach ($m as $nombre => $valor) {
                    $out[$k][$nombre][] = $valor;
                }
            }
        }

        return $out;
    }

    private function tablaPoliticas(array $r): void
    {
        $et = ['manual' => 'Manual', 'rop' => 'Punto de reorden', 'rop_temprana' => 'ROP + alerta temprana'];
        $filas = [];
        foreach ($r as $k => $m) {
            $filas[] = [$et[$k] ?? $k, $this->fmtIc($this->ic($m['cumpl']), 2), $this->fmtIc($this->ic($m['perdidas']), 1),
                $this->fmtIc($this->ic($m['ordenes']), 1), $this->fmtIc($this->ic($m['inv_v']), 0), $this->fmtIc($this->ic($m['neto']), 0)];
        }
        $this->table(['Política', 'Cumplimiento %', 'Unid. perdidas', 'Compras', 'Inventario Bs', 'Contribución neta Bs'], $filas);
    }

    private function resumirA(array $r): array
    {
        $o = [];
        foreach ($r as $k => $m) {
            foreach ($m as $nombre => $v) {
                $o[$k][$nombre] = $this->ic($v);
            }
        }

        return $o;
    }

    // ---------------- MODELO B ----------------
    private function teoriaMmc(float $lam, float $mu, int $c): array
    {
        $a = $lam / $mu;
        $rho = $a / $c;
        $s = 0.0;
        for ($k = 0; $k < $c; $k++) {
            $s += $a ** $k / $this->fact($k);
        }
        $top = $a ** $c / $this->fact($c) / (1 - $rho);
        $pw = $top / ($s + $top);

        return [$pw, $pw / ($c * $mu - $lam)];
    }

    private function fact(int $n): float
    {
        return $n <= 1 ? 1.0 : $n * $this->fact($n - 1);
    }

    /** Cola M/M/c en régimen estacionario: devuelve media y semiamplitud de la espera media (min). */
    private function colaEstacionaria(float $lam, float $mu, int $c, int $n = 20000, int $calent = 2000, int $reps = 20): array
    {
        $medias = [];
        for ($r = 0; $r < $reps; $r++) {
            $t = 0.0;
            $libre = array_fill(0, $c, 0.0);
            $suma = 0.0;
            $cuenta = 0;
            for ($i = 0; $i < $n; $i++) {
                $t += $this->expo(1 / $lam);
                $s = $this->expo(1 / $mu);
                $j = array_search(min($libre), $libre, true);
                $ini = max($t, $libre[$j]);
                if ($i >= $calent) {
                    $suma += $ini - $t;
                    $cuenta++;
                }
                $libre[$j] = $ini + $s;
            }
            $medias[] = 60 * $suma / $cuenta;
        }

        return $this->ic($medias);
    }

    /** Tres configuraciones de atención sobre las mismas llegadas y tiempos base. */
    private function correrCola(int $reps): array
    {
        $esc = ['A' => [1, 5.0], 'B' => [1, 2.5], 'C' => [2, 2.5]];
        $out = [];
        foreach ($esc as $k => $_) {
            $out[$k] = ['espera' => [], 'p10' => [], 'max' => [], 'util' => []];
        }
        for ($r = 0; $r < $reps; $r++) {
            $llegadas = [];
            foreach (self::LAM_PERFIL as $h => $lam) {
                $n = $this->poisson($lam);
                for ($i = 0; $i < $n; $i++) {
                    $llegadas[] = $h + $this->u();
                }
            }
            sort($llegadas);
            $base = [];
            foreach ($llegadas as $_) {
                $base[] = $this->expo(1.0);
            }
            foreach ($esc as $k => [$c, $serv]) {
                $libre = array_fill(0, $c, 0.0);
                $suma = 0.0;
                $mayor10 = 0;
                $maxw = 0.0;
                $servTot = 0.0;
                foreach ($llegadas as $i => $a) {
                    $s = $base[$i] * $serv / 60;
                    $j = array_search(min($libre), $libre, true);
                    $ini = max($a, $libre[$j]);
                    $w = ($ini - $a) * 60;
                    $suma += $w;
                    $maxw = max($maxw, $w);
                    if ($w > 10) {
                        $mayor10++;
                    }
                    $libre[$j] = $ini + $s;
                    $servTot += $s;
                }
                $n = max(1, count($llegadas));
                $fin = max($libre);
                $out[$k]['espera'][] = $suma / $n;
                $out[$k]['p10'][] = 100 * $mayor10 / $n;
                $out[$k]['max'][] = $maxw;
                $out[$k]['util'][] = $fin > 0 ? $servTot / ($c * $fin) : 0.0;
            }
        }

        return $out;
    }

    // ---------------- MODELO C ----------------
    private function montecarloPayback(int $n): array
    {
        $pb = [];
        $roi = [];
        for ($i = 0; $i < $n; $i++) {
            $inv = $this->triangular(1400, 1560, 1900);
            $ben = $this->triangular(100, 250, 400);
            $pb[] = $inv / $ben;
            $roi[] = (12 * $ben - $inv) / $inv * 100;
        }
        $cuenta = fn (array $x, callable $f) => 100 * count(array_filter($x, $f)) / count($x);

        return [
            'pb_media' => $this->media($pb), 'pb_med' => $this->percentil($pb, 50), 'pb_p5' => $this->percentil($pb, 5), 'pb_p95' => $this->percentil($pb, 95),
            'p6' => $cuenta($pb, fn ($v) => $v <= 6), 'p12' => $cuenta($pb, fn ($v) => $v <= 12),
            'roi_media' => $this->media($roi), 'p_roi_neg' => $cuenta($roi, fn ($v) => $v < 0),
        ];
    }
}
