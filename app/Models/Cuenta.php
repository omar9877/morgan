<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cuenta extends Model
{
    protected $table = 'cuentas';

    protected $fillable = ['nombre', 'tipo', 'saldo_inicial', 'activa'];

    protected function casts(): array
    {
        return ['saldo_inicial' => 'decimal:2', 'activa' => 'boolean'];
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoFinanciero::class);
    }

    /** Saldo = saldo inicial + ingresos - egresos (sin contar los movimientos anulados). */
    public function saldo(): float
    {
        $ingresos = (float) $this->movimientos()->whereNull('anulado_at')->where('tipo', 'ingreso')->sum('monto');
        $egresos = (float) $this->movimientos()->whereNull('anulado_at')->where('tipo', 'egreso')->sum('monto');

        return round((float) $this->saldo_inicial + $ingresos - $egresos, 2);
    }

    /** Cuenta por defecto para un tipo (efectivo, banco, paypal). */
    public static function paraTipo(string $tipo): self
    {
        return self::where('tipo', $tipo)->where('activa', true)->orderBy('id')->first()
            ?? self::where('activa', true)->orderBy('id')->firstOrFail();
    }
}
