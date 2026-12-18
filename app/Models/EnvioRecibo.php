<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cada intento de entregar un recibo por correo o WhatsApp, con su resultado real. */
class EnvioRecibo extends Model
{
    public const CORREO = 'correo';
    public const WHATSAPP = 'whatsapp';

    public const ENVIADO = 'enviado';
    public const FALLIDO = 'fallido';
    public const NO_CONFIGURADO = 'no_configurado';
    public const PENDIENTE = 'pendiente';

    public const MAX_INTENTOS = 5;

    protected $table = 'envios_recibo';

    // La columna no admite NULL: el modelo recién creado debe arrancar en 0 (si no, "intentos" quedaba null en memoria)
    protected $attributes = ['intentos' => 0];

    protected $fillable = [
        'recibo_id', 'canal', 'destino', 'estado', 'intentos', 'error',
        'referencia', 'proximo_intento_at', 'enviado_at',
    ];

    protected function casts(): array
    {
        return ['intentos' => 'integer', 'proximo_intento_at' => 'datetime', 'enviado_at' => 'datetime'];
    }

    public function recibo()
    {
        return $this->belongsTo(Recibo::class, 'recibo_id');
    }

    public function etiqueta(): string
    {
        return match ($this->estado) {
            self::ENVIADO => 'Enviado',
            self::FALLIDO => 'Falló',
            self::NO_CONFIGURADO => 'Canal sin configurar',
            default => 'Pendiente',
        };
    }

    public function clase(): string
    {
        return match ($this->estado) {
            self::ENVIADO => 'bg-success',
            self::FALLIDO => 'bg-danger',
            self::NO_CONFIGURADO => 'bg-secondary',
            default => 'bg-warning text-dark',
        };
    }
}
