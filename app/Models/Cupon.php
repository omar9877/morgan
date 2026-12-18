<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cupón con código personalizado que el cliente escribe en el carrito. */
class Cupon extends Model
{
    protected $table = 'cupones';

    public const TIPOS = ['porcentaje' => 'Porcentaje (%)', 'monto' => 'Importe fijo'];

    protected $fillable = [
        'codigo', 'descripcion', 'tipo', 'valor', 'fecha_inicio', 'fecha_fin', 'activo', 'usos_maximos',
        'usos_por_usuario', 'monto_minimo', 'aplica_a', 'solo_primera_compra', 'excluir_en_oferta', 'usos_count',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'monto_minimo' => 'decimal:2',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'activo' => 'boolean',
            'solo_primera_compra' => 'boolean',
            'excluir_en_oferta' => 'boolean',
        ];
    }

    public static function normalizarCodigo(?string $codigo): string
    {
        return mb_strtoupper(preg_replace('/\s+/', '', (string) $codigo));
    }

    public function productos()
    {
        return $this->belongsToMany(Producto::class, 'cupon_producto', 'cupon_id', 'producto_id')->withTrashed();
    }

    public function usos()
    {
        return $this->hasMany(CuponUso::class, 'cupon_id');
    }

    public function estado(): string
    {
        return match (true) {
            ! $this->activo => 'Pausado',
            $this->fecha_inicio->isFuture() => 'Programado',
            $this->fecha_fin !== null && $this->fecha_fin->copy()->endOfDay()->isPast() => 'Vencido',
            $this->usos_maximos !== null && $this->usos_count >= $this->usos_maximos => 'Agotado',
            default => 'Activo',
        };
    }

    public function claseEstado(): string
    {
        return ['Activo' => 'bg-success', 'Programado' => 'bg-info', 'Vencido' => 'bg-secondary', 'Pausado' => 'bg-secondary', 'Agotado' => 'bg-danger'][$this->estado()];
    }

    public function etiqueta(?string $divisa = null): string
    {
        $valor = rtrim(rtrim(number_format((float) $this->valor, 2, '.', ''), '0'), '.');

        return $this->tipo === 'porcentaje' ? "{$valor}% de descuento" : trim(($divisa ?? '') . ' ' . $valor) . ' de descuento';
    }
}
