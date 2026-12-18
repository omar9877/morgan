<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CuponUso extends Model
{
    protected $table = 'cupon_usos';

    protected $fillable = ['cupon_id', 'orden_id', 'usuario_id', 'monto'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2'];
    }

    public function cupon()
    {
        return $this->belongsTo(Cupon::class, 'cupon_id');
    }

    public function orden()
    {
        return $this->belongsTo(Orden::class, 'orden_id');
    }
}
