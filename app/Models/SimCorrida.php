<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Una corrida de la simulación. Vive en tablas sim_* propias: no está vinculada a las ventas reales.
 */
class SimCorrida extends Model
{
    protected $table = 'sim_corridas';

    protected $fillable = ['nombre', 'politica', 'dias', 'replicas', 'semilla', 'parametros', 'productos', 'resultados', 'usuario_id'];

    protected function casts(): array
    {
        return ['parametros' => 'array', 'productos' => 'array', 'resultados' => 'array'];
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id')->withTrashed();
    }
}
