<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Categoria extends Model
{
    /** @use HasFactory<\Database\Factories\CategoriaFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'imagen',
        'producto_destacado_id',
    ];

    public function productos()
    {
        return $this->hasMany(Producto::class);
    }

    /** Producto elegido en el administrador para el círculo de la tarjeta grande (puede ser null). */
    public function productoDestacado()
    {
        return $this->belongsTo(Producto::class, 'producto_destacado_id')->withTrashed();
    }

    /** URL de la foto personalizada, o null si la categoría no tiene. */
    public function urlImagenPropia(): ?string
    {
        return $this->imagen ? asset('storage/' . $this->imagen) : null;
    }

    /** Imagen que se muestra en el círculo del carrusel de categorías. */
    public function urlCirculo(): string
    {
        return $this->urlImagenPropia() ?? $this->getAttribute('foto_auto') ?? asset('img/sin-foto.svg');
    }

    /** Imagen que se muestra en el círculo de la tarjeta grande. */
    public function urlTarjeta(): string
    {
        return $this->getAttribute('foto_producto')
            ?? $this->urlImagenPropia()
            ?? $this->getAttribute('foto_auto')
            ?? asset('img/sin-foto.svg');
    }
}
