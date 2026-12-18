<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Precio de una empresa de encomiendas para enviar a un departamento de Bolivia. */
class TarifaEncomienda extends Model
{
    protected $table = 'tarifas_encomienda';

    protected $fillable = ['empresa_id', 'departamento', 'ciudad_destino', 'precio', 'detalle', 'tiempo', 'activo'];

    protected function casts(): array
    {
        return ['precio' => 'decimal:2', 'activo' => 'boolean'];
    }

    public function empresa()
    {
        return $this->belongsTo(EmpresaEncomienda::class, 'empresa_id');
    }

    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }
}
