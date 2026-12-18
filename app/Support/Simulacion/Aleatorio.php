<?php

namespace App\Support\Simulacion;

/**
 * Generador de números aleatorios con semilla (mulberry32).
 * Con la misma semilla produce siempre la misma secuencia, en cualquier versión de PHP,
 * lo que permite repetir un experimento y comparar políticas con los mismos datos (números aleatorios comunes).
 */
class Aleatorio
{
    private int $estado;
    private ?float $normalGuardada = null;

    public function __construct(int $semilla)
    {
        $this->estado = $semilla & 0xFFFFFFFF;
    }

    /** Multiplicación de 32 bits sin desbordar los enteros de PHP. */
    private static function mul32(int $a, int $b): int
    {
        return ((($a & 0xFFFF) * $b) + (((($a >> 16) * $b) & 0xFFFF) << 16)) & 0xFFFFFFFF;
    }

    /** Uniforme en [0, 1). */
    public function u(): float
    {
        $this->estado = ($this->estado + 0x6D2B79F5) & 0xFFFFFFFF;
        $t = $this->estado;
        $t = self::mul32($t ^ ($t >> 15), $t | 1);
        $t = ($t ^ ($t + self::mul32($t ^ ($t >> 7), $t | 61))) & 0xFFFFFFFF;

        return (($t ^ ($t >> 14)) & 0xFFFFFFFF) / 4294967296.0;
    }

    public function exponencial(float $media): float
    {
        return -log(1.0 - $this->u()) * $media;
    }

    public function normal(): float
    {
        if ($this->normalGuardada !== null) {
            $z = $this->normalGuardada;
            $this->normalGuardada = null;

            return $z;
        }
        $u1 = max($this->u(), 1e-12);
        $r = sqrt(-2.0 * log($u1));
        $ang = 2.0 * M_PI * $this->u();
        $this->normalGuardada = $r * sin($ang);

        return $r * cos($ang);
    }

    /** Gamma(forma, escala) por Marsaglia-Tsang. */
    public function gamma(float $forma, float $escala): float
    {
        if ($forma < 1.0) {
            return $this->gamma($forma + 1.0, $escala) * pow(max($this->u(), 1e-12), 1.0 / $forma);
        }
        $d = $forma - 1.0 / 3.0;
        $c = 1.0 / sqrt(9.0 * $d);
        while (true) {
            do {
                $x = $this->normal();
                $v = 1.0 + $c * $x;
            } while ($v <= 0);
            $v = $v * $v * $v;
            $u = $this->u();
            if ($u < 1.0 - 0.0331 * pow($x, 4) || log(max($u, 1e-300)) < 0.5 * $x * $x + $d * (1.0 - $v + log($v))) {
                return $d * $v * $escala;
            }
        }
    }

    /** Poisson(media). Para medias grandes se reparte en partes pequeñas (suma de Poisson independientes). */
    public function poisson(float $media): int
    {
        if ($media <= 0) {
            return 0;
        }
        $partes = (int) ceil($media / 20.0);
        $m = $media / $partes;
        $limite = exp(-$m);
        $total = 0;
        for ($i = 0; $i < $partes; $i++) {
            $k = 0;
            $p = 1.0;
            do {
                $k++;
                $p *= $this->u();
            } while ($p > $limite);
            $total += $k - 1;
        }

        return $total;
    }

    public function binomial(int $n, float $p): int
    {
        $k = 0;
        for ($i = 0; $i < $n; $i++) {
            if ($this->u() < $p) {
                $k++;
            }
        }

        return $k;
    }

    /** Triangular(mínimo, moda, máximo) por transformada inversa. */
    public function triangular(float $min, float $moda, float $max): float
    {
        if ($max <= $min) {
            return $min;
        }
        $u = $this->u();
        $f = ($moda - $min) / ($max - $min);

        return $u < $f
            ? $min + sqrt($u * ($max - $min) * ($moda - $min))
            : $max - sqrt((1.0 - $u) * ($max - $min) * ($max - $moda));
    }
}
