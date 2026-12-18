<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Compra extends Model
{
    protected $table = 'compras';

    protected $fillable = ['periodo_id', 'proveedor_id', 'fecha', 'referencia', 'total', 'cuenta_id', 'notas', 'usuario_id'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'total' => 'decimal:2'];
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class, 'periodo_id');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class)->withTrashed();
    }

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function detalles()
    {
        return $this->hasMany(CompraDetalle::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id')->withTrashed();
    }
}
