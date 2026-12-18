<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ajustes de la portada guardados como JSON por clave (secciones, beneficios, acerca, redes). */
class PortadaConfig extends Model
{
    protected $table = 'portada_config';
    protected $fillable = ['clave', 'valor'];

    /** Lectura en memoria durante la petición: una sola consulta para todas las claves. */
    private static ?array $memoria = null;

    public static function obtener(string $clave, mixed $porDefecto = null): mixed
    {
        self::$memoria ??= self::query()->pluck('valor', 'clave')->all();

        if (! array_key_exists($clave, self::$memoria) || self::$memoria[$clave] === null) {
            return $porDefecto;
        }

        $decodificado = json_decode(self::$memoria[$clave], true);

        return json_last_error() === JSON_ERROR_NONE ? $decodificado : $porDefecto;
    }

    public static function guardar(string $clave, mixed $valor): void
    {
        self::updateOrCreate(['clave' => $clave], ['valor' => json_encode($valor, JSON_UNESCAPED_UNICODE)]);
        self::$memoria = null;
    }
}
