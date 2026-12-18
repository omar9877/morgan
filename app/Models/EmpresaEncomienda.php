<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Empresa de transporte (flota o aérea) que realiza encomiendas. */
class EmpresaEncomienda extends Model
{
    protected $table = 'empresas_encomienda';

    public const TIPOS = ['flota' => 'Via terrestre (flota/Bus)', 'aerea' => 'Via aérea (avión)'];

    protected $fillable = ['nombre', 'tipo', 'telefono', 'direccion_origen', 'maps_url', 'notas', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function tarifas()
    {
        return $this->hasMany(TarifaEncomienda::class, 'empresa_id');
    }

    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }
}
