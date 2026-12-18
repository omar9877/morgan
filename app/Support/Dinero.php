<?php

namespace App\Support;

class Dinero
{
    /** 120 → "120"; 94.5 → "94.50" (enteros sin decimales, el resto con dos). */
    public static function formato(float|int|string|null $valor): string
    {
        $valor = round((float) $valor, 2);

        return abs($valor - round($valor)) < 0.005 ? number_format($valor, 0, '.', '') : number_format($valor, 2, '.', '');
    }
}
