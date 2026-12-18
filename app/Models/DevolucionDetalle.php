<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DevolucionDetalle extends Model
{
    protected $table = 'devolucion_detalles';

    protected $fillable = ['devolucion_id', 'detalle_orden_id', 'producto_id', 'cantidad', 'precio', 'costo', 'vuelve_al_inventario'];

    protected function casts(): array
    {
        return ['precio' => 'decimal:2', 'costo' => 'decimal:4', 'vuelve_al_inventario' => 'boolean'];
    }

    public function devolucion()
    {
        return $this->belongsTo(Devolucion::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class)->withTrashed();
    }
}
