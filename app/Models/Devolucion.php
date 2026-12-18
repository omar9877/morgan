<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Devolucion extends Model
{
    protected $table = 'devoluciones';

    protected $fillable = ['orden_id', 'fecha', 'motivo', 'monto_reembolsado', 'cuenta_id', 'notas', 'usuario_id'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'monto_reembolsado' => 'decimal:2'];
    }

    public function orden()
    {
        return $this->belongsTo(Orden::class, 'orden_id');
    }

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function detalles()
    {
        return $this->hasMany(DevolucionDetalle::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id')->withTrashed();
    }
}
