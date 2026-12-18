<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Periodo extends Model
{
    public const ABIERTO = 'abierto';
    public const CERRADO = 'cerrado';

    protected $table = 'periodos';

    protected $fillable = [
        'nombre', 'fecha_inicio', 'fecha_fin', 'estado',
        'total_compra', 'gastos_viaje', 'gastos_fijos', 'factor_viaje', 'factor_fijo', 'cerrado_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'total_compra' => 'decimal:4',
            'gastos_viaje' => 'decimal:2',
            'gastos_fijos' => 'decimal:2',
            'factor_viaje' => 'decimal:8',
            'factor_fijo' => 'decimal:8',
            'cerrado_at' => 'datetime',
        ];
    }

    public function gastos()
    {
        return $this->hasMany(GastoPeriodo::class, 'periodo_id');
    }

    public function compras()
    {
        return $this->hasMany(Compra::class, 'periodo_id');
    }

    public function estaCerrado(): bool
    {
        return $this->estado === self::CERRADO;
    }

    /** Factor total de gastos (viaje + fijos) que llevan los productos comprados en este período. */
    public function factorTotal(): float
    {
        return (float) $this->factor_viaje + (float) $this->factor_fijo;
    }
}
