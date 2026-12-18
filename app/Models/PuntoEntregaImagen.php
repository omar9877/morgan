<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PuntoEntregaImagen extends Model
{
    protected $table = 'punto_entrega_imagenes';

    protected $fillable = ['punto_entrega_id', 'imagen'];

    public function punto()
    {
        return $this->belongsTo(PuntoEntrega::class, 'punto_entrega_id');
    }
}
