<?php

namespace App\Support;

/**
 * Departamentos de Bolivia, países y teléfonos por país (configuración en config/ubicaciones.php).
 * Una "ubicación" se escribe "BO|La Paz" (departamento de Bolivia) o "PE" (otro país).
 */
class Ubicaciones
{
    public const BASE = 'BO';

    public static function departamentos(): array
    {
        return config('ubicaciones.departamentos', []);
    }

    public static function paises(): array
    {
        return config('ubicaciones.paises', []);
    }

    public static function nombrePais(?string $codigo): string
    {
        $codigo = strtoupper((string) $codigo);

        return self::paises()[$codigo]['nombre'] ?? ($codigo !== '' ? $codigo : 'Sin especificar');
    }

    public static function capital(?string $departamento): ?string
    {
        return self::departamentos()[$departamento] ?? null;
    }

    public static function esDepartamento(?string $departamento): bool
    {
        return array_key_exists((string) $departamento, self::departamentos());
    }

    /** Países vecinos (después de Bolivia) y el resto, ya con su nombre. */
    public static function gruposPaises(): array
    {
        $paises = self::paises();
        $vecinos = config('ubicaciones.vecinos', []);

        $grupo = fn (array $codigos) => collect($codigos)->mapWithKeys(fn ($c) => [$c => $paises[$c]['nombre']])->all();

        $otros = collect($paises)->except(array_merge([self::BASE, 'OT'], $vecinos))->map(fn ($p) => $p['nombre'])->sort()->all();
        $otros['OT'] = $paises['OT']['nombre'];

        return ['vecinos' => $grupo($vecinos), 'otros' => $otros];
    }

    /** Texto de una opción de departamento: "La Paz — capital: La Paz (sede del Gobierno)". */
    public static function etiquetaDepartamento(string $departamento): string
    {
        $capital = self::capital($departamento);
        $nota = config('ubicaciones.notas_capital.' . $departamento);

        return $departamento . ' — ' . $capital . ($nota ? " ({$nota})" : '');
    }

    /** "BO|La Paz" o "PE"  →  ['pais' => 'BO', 'departamento' => 'La Paz'] (null si no es válida). */
    public static function separar(?string $valor): ?array
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        if (str_contains($valor, '|')) {
            [$pais, $departamento] = array_pad(explode('|', $valor, 2), 2, '');

            return strtoupper($pais) === self::BASE && self::esDepartamento($departamento)
                ? ['pais' => self::BASE, 'departamento' => $departamento]
                : null;
        }

        $pais = strtoupper($valor);

        if ($pais === self::BASE || ! isset(self::paises()[$pais])) {
            return null; // Bolivia exige el departamento
        }

        return ['pais' => $pais, 'departamento' => null];
    }

    /** Operación inversa de separar(): el valor que lleva el <select>. */
    public static function juntar(?string $pais, ?string $departamento): string
    {
        $pais = strtoupper((string) $pais);

        if ($pais === self::BASE || ($pais === '' && $departamento)) {
            return $departamento && self::esDepartamento($departamento) ? self::BASE . '|' . $departamento : '';
        }

        return isset(self::paises()[$pais]) ? $pais : '';
    }

    /** Texto legible del destino: "La Paz, Bolivia" o "Perú". */
    public static function texto(?string $pais, ?string $departamento): string
    {
        if (strtoupper((string) $pais) === self::BASE || (! $pais && $departamento)) {
            return trim(($departamento ?: 'Bolivia') . ', Bolivia', ', ');
        }

        return self::nombrePais($pais);
    }

    // ------------------------------------------------------------------ Teléfonos

    public static function prefijo(?string $pais): string
    {
        return self::paises()[strtoupper((string) $pais)]['prefijo'] ?? '';
    }

    /** Solo dígitos del número nacional, sin el prefijo del país si lo trae. */
    public static function numeroNacional(?string $pais, ?string $valor): string
    {
        $digitos = preg_replace('/\D+/', '', (string) $valor);
        $prefijo = self::prefijo($pais);
        $regla = self::paises()[strtoupper((string) $pais)] ?? self::paises()['OT'];

        if ($prefijo !== '' && str_starts_with($digitos, $prefijo) && strlen($digitos) > $regla['max']) {
            $digitos = substr($digitos, strlen($prefijo));
        }

        return $digitos;
    }

    /** Mensaje de error si el teléfono no es válido para el país; null si está bien. */
    public static function errorTelefono(?string $pais, ?string $valor): ?string
    {
        $pais = strtoupper((string) $pais) ?: self::BASE;
        $regla = self::paises()[$pais] ?? self::paises()['OT'];
        $numero = self::numeroNacional($pais, $valor);
        $nombre = $regla['nombre'];

        if (preg_match('/[^0-9+\-\s().]/', (string) $valor)) {
            return 'El teléfono solo puede llevar números, espacios y los signos + - ( ).';
        }

        if (strlen($numero) < $regla['min'] || strlen($numero) > $regla['max']) {
            $cantidad = $regla['min'] === $regla['max'] ? "{$regla['min']} dígitos" : "entre {$regla['min']} y {$regla['max']} dígitos";

            return "El teléfono de {$nombre} debe tener {$cantidad} (sin el prefijo +{$regla['prefijo']}). Ejemplo: {$regla['ejemplo']}.";
        }

        if ($regla['patron'] && ! preg_match($regla['patron'], $numero)) {
            return "Ese número no parece un teléfono válido de {$nombre}. Ejemplo: {$regla['ejemplo']}.";
        }

        return null;
    }

    /** "+591 71234567" listo para guardar (se asume que el número ya fue validado). */
    public static function formatearTelefono(?string $pais, ?string $valor): ?string
    {
        if (! filled($valor)) {
            return null;
        }

        $pais = strtoupper((string) $pais) ?: self::BASE;
        $numero = self::numeroNacional($pais, $valor);
        $prefijo = self::prefijo($pais);

        return $prefijo !== '' ? "+{$prefijo} {$numero}" : $numero;
    }

    /** Lo guardado ("+591 71234567") → número nacional para mostrarlo en un formulario. */
    public static function telefonoParaFormulario(?string $pais, ?string $guardado): string
    {
        return $guardado ? self::numeroNacional($pais ?: self::BASE, $guardado) : '';
    }

    /** Datos para el JavaScript de validación en el navegador. */
    public static function paraJs(): array
    {
        return [
            'base' => self::BASE,
            'paises' => collect(self::paises())->map(fn ($p, $codigo) => [
                'nombre' => $p['nombre'], 'prefijo' => $p['prefijo'], 'min' => $p['min'], 'max' => $p['max'],
                'patron' => $p['patron'] ? trim($p['patron'], '/') : null, 'ejemplo' => $p['ejemplo'],
            ])->all(),
        ];
    }
}
