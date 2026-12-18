<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortadaFoto extends Model
{
    protected $table = 'portada_fotos';
    protected $fillable = ['tipo', 'imagen', 'descripcion', 'enlace', 'orden'];

    public function scopeDe($query, string $tipo)
    {
        return $query->where('tipo', $tipo)->orderBy('orden')->orderBy('id');
    }

    public function url(): string
    {
        return asset('storage/' . $this->imagen);
    }
}
