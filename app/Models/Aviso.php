<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Notificación dentro de la tienda para el cliente (pago confirmado, recibo, envío...). */
class Aviso extends Model
{
    protected $table = 'avisos';

    protected $fillable = ['usuario_id', 'tipo', 'titulo', 'mensaje', 'url', 'leido_at'];

    protected function casts(): array
    {
        return ['leido_at' => 'datetime'];
    }

    public function scopeSinLeer($query)
    {
        return $query->whereNull('leido_at');
    }

    public function icono(): string
    {
        return match ($this->tipo) {
            'pago_confirmado' => 'bi-check-circle',
            'recibo' => 'bi-receipt',
            'pedido_enviado' => 'bi-truck',
            'pedido_entregado' => 'bi-box-seam',
            'pedido_cancelado' => 'bi-x-circle',
            default => 'bi-bell',
        };
    }
}
