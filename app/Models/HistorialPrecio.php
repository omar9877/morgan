<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistorialPrecio extends Model
{
    protected $table = 'historial_precios';

    protected $fillable = ['producto_id', 'precio_compra', 'precio_venta', 'motivo', 'usuario_id'];

    protected function casts(): array
    {
        return ['precio_compra' => 'decimal:2', 'precio_venta' => 'decimal:2'];
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class)->withTrashed();
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id')->withTrashed();
    }
}
