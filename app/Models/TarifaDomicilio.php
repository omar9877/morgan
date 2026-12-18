<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Costo adicional de la entrega a domicilio según ciudad y zona. */
class TarifaDomicilio extends Model
{
    protected $table = 'tarifas_domicilio';

    protected $fillable = ['ciudad', 'zona', 'costo', 'tiempo', 'descripcion', 'activo', 'orden', 'acepta_tarjeta'];

    protected function casts(): array
    {
        return ['costo' => 'decimal:2', 'activo' => 'boolean', 'orden' => 'integer', 'acepta_tarjeta' => 'boolean'];
    }

    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }
}
