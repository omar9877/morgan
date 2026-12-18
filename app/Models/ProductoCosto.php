<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductoCosto extends Model
{
    protected $table = 'producto_costos';

    protected $fillable = [
        'producto_id',
        'concepto',
        'monto',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
        ];
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}
