<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Una visita = un visitante (sesión) en un día, con el lugar desde donde nos visita. */
class Visita extends Model
{
    protected $table = 'visitas';

    protected $fillable = ['fecha', 'sesion', 'pais', 'departamento', 'usuario_id', 'origen'];
}
