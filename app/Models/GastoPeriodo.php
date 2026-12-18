<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GastoPeriodo extends Model
{
    public const VIAJE = 'viaje';
    public const FIJO = 'fijo';

    protected $table = 'gastos_periodo';

    protected $fillable = ['periodo_id', 'tipo', 'concepto', 'monto'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2'];
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class, 'periodo_id');
    }
}
