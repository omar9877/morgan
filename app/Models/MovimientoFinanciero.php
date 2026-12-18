<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoFinanciero extends Model
{
    protected $table = 'movimientos_financieros';

    protected $fillable = [
        'fecha', 'tipo', 'cuenta_id', 'categoria_financiera_id', 'concepto', 'monto',
        'metodo_pago', 'origen_tipo', 'origen_id', 'usuario_id', 'anulado_at', 'nota',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'monto' => 'decimal:2', 'anulado_at' => 'datetime'];
    }

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function categoria()
    {
        return $this->belongsTo(CategoriaFinanciera::class, 'categoria_financiera_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id')->withTrashed();
    }

    public function scopeVigentes($query)
    {
        return $query->whereNull('anulado_at');
    }

    public function estaAnulado(): bool
    {
        return $this->anulado_at !== null;
    }

    /** Los movimientos creados por otros módulos (ventas, compras, devoluciones) no se editan a mano. */
    public function esAutomatico(): bool
    {
        return $this->origen_tipo !== null;
    }
}
