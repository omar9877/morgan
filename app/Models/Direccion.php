<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Direccion extends Model
{
    protected $table = 'direcciones';

    protected $fillable = ['usuario_id', 'alias', 'departamento', 'direccion', 'telefono', 'referencia', 'predeterminada'];

    protected function casts(): array
    {
        return ['predeterminada' => 'boolean'];
    }

    /** Texto listo para el campo "datos del envío" del carrito. */
    public function comoTexto(): string
    {
        return collect([
            $this->departamento,
            $this->telefono ? 'Tel. ' . $this->telefono : null,
            $this->direccion,
            $this->referencia,
        ])->filter()->implode(', ');
    }
}
