<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Lista única de ocasiones comerciales (Súper oferta, Black Friday, Navidad, Día de la madre…).
 * La usan el sello de las tarjetas de oferta y el botón de los banners: según las palabras del
 * nombre, devuelven el diseño (variante de color) y el icono que corresponden.
 *
 * Variantes de color: super (vino) · negro · verde · claro · dorado.
 */
class TemaOcasion
{
    public const VARIANTES = ['super', 'negro', 'verde', 'claro', 'dorado'];

    /** [variante, icono, palabras clave sin tildes y en minúscula] — se evalúan en este orden. */
    private const TEMAS = [
        ['super',  'bi-lightning-charge-fill', ['super', 'mega', 'hot sale', 'hotsale', 'relampago', 'flash']],
        ['negro',  'bi-stars',                 ['black', 'cyber', 'viernes negro', 'noche']],
        ['verde',  'bi-gift-fill',             ['navidad', 'navide', 'fin de ano', 'ano nuevo', 'reyes', 'regalo']],
        ['claro',  'bi-heart-fill',            ['madre', 'padre', 'amor', 'valentin', 'mujer', 'ninos', 'familia']],
        ['super',  'bi-fire',                  ['liquid', 'remate', 'outlet', 'saldo', 'ultim', 'hasta agotar']],
        ['dorado', 'bi-trophy-fill',           ['aniversario', 'especial', 'premium', 'vip', 'exclusiv', 'estreno', 'lanzamiento', 'bienvenid']],
    ];

    /**
     * @return array{0: string, 1: string} [variante, icono]
     */
    public static function para(?string $texto, string $varianteBase = 'super', string $iconoBase = 'bi-tag-fill'): array
    {
        $normalizado = Str::lower(Str::ascii((string) $texto));

        foreach (self::TEMAS as [$variante, $icono, $palabras]) {
            foreach ($palabras as $palabra) {
                if (str_contains($normalizado, $palabra)) {
                    return [$variante, $icono];
                }
            }
        }

        return [$varianteBase, $iconoBase];
    }
}
