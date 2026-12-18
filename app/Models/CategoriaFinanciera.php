<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoriaFinanciera extends Model
{
    protected $table = 'categorias_financieras';

    public const GRUPOS = [
        'venta' => 'Venta',
        'compra' => 'Compra de mercancía',
        'devolucion' => 'Devolución / reembolso',
        'gasto_operativo' => 'Gasto operativo',
        'retiro' => 'Retiro del propietario',
        'otro' => 'Otro',
    ];

    protected $fillable = ['nombre', 'tipo', 'grupo', 'sistema'];

    protected function casts(): array
    {
        return ['sistema' => 'boolean'];
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoFinanciero::class, 'categoria_financiera_id');
    }

    public static function delGrupo(string $grupo): self
    {
        return self::where('grupo', $grupo)->orderBy('id')->firstOrFail();
    }
}
