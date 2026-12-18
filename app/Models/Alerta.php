<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alerta extends Model
{
    protected $table = 'alertas';

    public const TIPOS = [
        'agotado' => 'Producto agotado',
        'por_agotarse' => 'Por agotarse (según ventas)',
        'stock_bajo' => 'Stock bajo',
        'alta_demanda' => 'Alta demanda',
        'pago_pendiente' => 'Pago pendiente',
        'pago_vencido' => 'Pedido vencido',
        'venta' => 'Venta realizada',
        'error_transaccion' => 'Error en una transacción',
    ];

    public const ORDEN_PRIORIDAD = ['alta' => 1, 'media' => 2, 'baja' => 3];

    protected $fillable = ['tipo', 'prioridad', 'titulo', 'mensaje', 'producto_id', 'orden_id', 'leida_at', 'resuelta_at'];

    protected function casts(): array
    {
        return ['leida_at' => 'datetime', 'resuelta_at' => 'datetime'];
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class)->withTrashed();
    }

    public function orden()
    {
        return $this->belongsTo(Orden::class, 'orden_id');
    }

    public function scopeActivas($query)
    {
        return $query->whereNull('resuelta_at');
    }

    public function claseBadge(): string
    {
        return match ($this->prioridad) {
            'alta' => 'bg-danger',
            'media' => 'bg-warning text-dark',
            default => 'bg-info text-dark',
        };
    }

    public function icono(): string
    {
        return match ($this->tipo) {
            'agotado' => 'bi-x-octagon',
            'por_agotarse', 'stock_bajo' => 'bi-exclamation-triangle',
            'alta_demanda' => 'bi-fire',
            'pago_pendiente', 'pago_vencido' => 'bi-hourglass-split',
            'venta' => 'bi-cash-coin',
            'error_transaccion' => 'bi-bug',
            default => 'bi-bell',
        };
    }
}
