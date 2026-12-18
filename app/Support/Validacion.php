<?php

namespace App\Support;

use Illuminate\Validation\Validator;

/**
 * Reglas comunes de correo, contraseña y teléfono, para que registro, administración de usuarios
 * y perfil validen exactamente lo mismo.
 */
class Validacion
{
    /** Correo con formato válido y dominio completo (por ejemplo, .com). */
    public static function correo(array $extra = []): array
    {
        return array_merge(['required', 'string', 'max:255', 'email', 'regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/'], $extra);
    }

    /** Contraseña: mínimo 8 caracteres, una mayúscula y un número. */
    public static function clave(bool $obligatoria = true, bool $confirmada = true): array
    {
        $reglas = [$obligatoria ? 'required' : 'nullable', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/[0-9]/'];

        if ($confirmada) {
            $reglas[] = 'confirmed';
        }

        return $reglas;
    }

    public static function mensajes(): array
    {
        return [
            'email.email' => 'Escribe un correo válido, por ejemplo nombre@dominio.com.',
            'email.regex' => 'El correo debe incluir un dominio completo, por ejemplo nombre@dominio.com.',
            'email.unique' => 'Ese correo ya está registrado.',
            'email.required' => 'Escribe tu correo electrónico.',
            'password.required' => 'Escribe una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.regex' => 'La contraseña debe incluir al menos una letra mayúscula y un número.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
            'name.required' => 'Escribe tu nombre completo.',
        ];
    }

    /** Agrega al validador el control del teléfono según el país elegido. */
    public static function telefonoPorPais(Validator $validador, string $campo, ?string $pais): void
    {
        $validador->after(function (Validator $v) use ($campo, $pais) {
            $valor = $v->getData()[$campo] ?? null;

            if (! filled($valor) || $v->errors()->has($campo)) {
                return;
            }

            if ($error = Ubicaciones::errorTelefono($pais, $valor)) {
                $v->errors()->add($campo, $error);
            }
        });
    }
}
