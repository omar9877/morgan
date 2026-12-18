<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = [
        'titulo', 'descripcion', 'texto_boton', 'enlace_tipo', 'enlace_valor',
        'imagen_escritorio', 'imagen_movil', 'duracion_segundos', 'orden', 'activo',
        'publicar_desde', 'publicar_hasta',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'publicar_desde' => 'datetime',
            'publicar_hasta' => 'datetime',
        ];
    }

    public const TIPOS_ENLACE = [
        'ninguno' => 'Sin enlace',
        'producto' => 'Un producto',
        'categoria' => 'Una categoría',
        'descuentos' => 'Página de descuentos',
        'promociones' => 'Página de promociones',
        'url' => 'Otra dirección web',
    ];

    /** Activos y dentro de su fecha de publicación, en el orden elegido. */
    public function scopeVigentes($query)
    {
        $ahora = now();

        return $query->where('activo', true)
            ->where(fn ($q) => $q->whereNull('publicar_desde')->orWhere('publicar_desde', '<=', $ahora))
            ->where(fn ($q) => $q->whereNull('publicar_hasta')->orWhere('publicar_hasta', '>=', $ahora))
            ->orderBy('orden')->orderBy('id');
    }

    public function estaVigente(): bool
    {
        return $this->activo
            && (! $this->publicar_desde || $this->publicar_desde->lte(now()))
            && (! $this->publicar_hasta || $this->publicar_hasta->gte(now()));
    }

    public function urlEscritorio(): string
    {
        return asset('storage/' . $this->imagen_escritorio);
    }

    public function urlMovil(): ?string
    {
        return $this->imagen_movil ? asset('storage/' . $this->imagen_movil) : null;
    }

    /** Dirección a la que lleva el banner, o null si no tiene enlace o el destino ya no existe. */
    public function urlEnlace(): ?string
    {
        return match ($this->enlace_tipo) {
            'producto' => ($p = Producto::find($this->enlace_valor)) ? url('/producto/' . $p->id) : null,
            'categoria' => ($c = Categoria::find($this->enlace_valor)) ? route('web.categoria', $c->slug) : null,
            'descuentos' => route('web.descuentos'),
            'promociones' => route('web.promociones'),
            'url' => filter_var($this->enlace_valor, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', (string) $this->enlace_valor) ? $this->enlace_valor : null,
            default => null,
        };
    }
}
