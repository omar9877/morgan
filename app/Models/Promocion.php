<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Descuento o promoción que se aplica solo a los productos elegidos, entre dos fechas. */
class Promocion extends Model
{
    protected $table = 'promociones';

    public const CLASES = ['descuento' => 'Descuento', 'promocion' => 'Promoción'];
    public const TIPOS = ['porcentaje' => 'Porcentaje (%)', 'monto' => 'Importe fijo'];

    protected $fillable = ['nombre', 'clase', 'descripcion', 'tipo', 'valor', 'fecha_inicio', 'fecha_fin', 'activa'];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'activa' => 'boolean',
        ];
    }

    public function productos()
    {
        return $this->belongsToMany(Producto::class, 'promocion_producto', 'promocion_id', 'producto_id')->withTrashed();
    }

    public function scopeVigentes($query)
    {
        $hoy = now()->toDateString();

        return $query->where('activa', true)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', $hoy));
    }

    public function esVigente(): bool
    {
        if (! $this->activa || $this->fecha_inicio->isFuture()) {
            return false;
        }

        return $this->fecha_fin === null || ! $this->fecha_fin->copy()->endOfDay()->isPast();
    }

    /** Estado para mostrar en el panel: Vigente | Programada | Vencida | Pausada. */
    public function estado(): string
    {
        return match (true) {
            ! $this->activa => 'Pausada',
            $this->fecha_inicio->isFuture() => 'Programada',
            $this->fecha_fin !== null && $this->fecha_fin->copy()->endOfDay()->isPast() => 'Vencida',
            default => 'Vigente',
        };
    }

    public function claseEstado(): string
    {
        return ['Vigente' => 'bg-success', 'Programada' => 'bg-info', 'Vencida' => 'bg-secondary', 'Pausada' => 'bg-secondary'][$this->estado()];
    }

    /** Precio de lista → precio con esta promoción (2 decimales, nunca menor a 0). */
    public function aplicar(float $precioLista): float
    {
        $valor = (float) $this->valor;
        $final = $this->tipo === 'porcentaje' ? $precioLista * (1 - min($valor, 100) / 100) : $precioLista - $valor;

        return (float) max(0, round($final, 2));
    }

    /** Texto corto de la etiqueta: "-20%" o "-Bs 15". */
    public function etiqueta(?string $divisa = null): string
    {
        $valor = rtrim(rtrim(number_format((float) $this->valor, 2, '.', ''), '0'), '.');

        return $this->tipo === 'porcentaje' ? "-{$valor}%" : '-' . trim(($divisa ?? '') . ' ' . $valor);
    }
}
