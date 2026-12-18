<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Punto de entrega personal (entrega en mano) en La Paz o El Alto. */
class PuntoEntrega extends Model
{
    protected $table = 'puntos_entrega';

    public const CIUDADES = ['La Paz', 'El Alto'];

    protected $fillable = ['ciudad', 'zona', 'nombre', 'direccion', 'referencia', 'horario', 'maps_url', 'activo', 'orden', 'acepta_tarjeta'];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'orden' => 'integer', 'acepta_tarjeta' => 'boolean'];
    }

    public function imagenes()
    {
        return $this->hasMany(PuntoEntregaImagen::class, 'punto_entrega_id');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    /** Borra el punto junto con los archivos de sus fotos. */
    public function eliminarConFotos(): void
    {
        foreach ($this->imagenes as $imagen) {
            Storage::disk('public')->delete($imagen->imagen);
        }
        $this->delete();
    }
}
