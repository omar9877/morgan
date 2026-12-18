<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CierreCaja extends Model
{
    protected $table = 'cierres_caja';

    protected $fillable = ['cuenta_id', 'fecha', 'saldo_sistema', 'saldo_contado', 'diferencia', 'observacion', 'usuario_id'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'saldo_sistema' => 'decimal:2',
            'saldo_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
        ];
    }

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id')->withTrashed();
    }
}
