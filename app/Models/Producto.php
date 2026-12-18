<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\CostoService;

class Producto extends Model
{
    /** @use HasFactory<\Database\Factories\ProductoFactory> */
    use HasFactory, SoftDeletes;

    /** Motivo que se guarda en el historial de precios para los cambios de esta petición. */
    public static ?string $motivoHistorial = null;

    protected $fillable = [
        'categoria_id',
        'nombre',
        'codigo',
        'descripcion_corta',
        'descripcion_larga',
        'precio_compra',
        'porcentaje_ganancia',
        'precio_venta',
        'stock',
        'stock_minimo',
        'dias_reposicion',
    ];

    protected function casts(): array
    {
        return [
            'precio_compra' => 'decimal:2',
            'precio_venta' => 'decimal:2', // precio final con 2 decimales (CostoService, F9)
            'porcentaje_ganancia' => 'decimal:2',
            'factor_gastos' => 'decimal:8',
            'puntaje_popularidad' => 'decimal:2',
            'venta_diaria' => 'decimal:3',
            'metricas_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Historial de precios: cada vez que cambia el costo o el precio de venta
        static::saved(function (Producto $producto) {
            if ($producto->precio_venta > 0 && $producto->wasChanged(['precio_compra', 'precio_venta'])) {
                HistorialPrecio::create([
                    'producto_id' => $producto->id,
                    'precio_compra' => $producto->precio_compra,
                    'precio_venta' => $producto->precio_venta,
                    'motivo' => self::$motivoHistorial ?? 'Actualización de precio',
                    'usuario_id' => Auth::id(),
                ]);
            }
        });
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoInventario::class);
    }

    public function historialPrecios()
    {
        return $this->hasMany(HistorialPrecio::class);
    }

    /** Punto de reorden: unidades por debajo de las cuales hay que reponer (considera la velocidad de venta). */
    public function puntoReorden(): int
    {
        $porVelocidad = (int) ceil((float) $this->venta_diaria * ($this->dias_reposicion + 3));

        return max((int) $this->stock_minimo, $porVelocidad);
    }

    /** Días que alcanza el stock al ritmo de venta actual (null si no se está vendiendo). */
    public function diasDeCobertura(): ?float
    {
        $venta = (float) $this->venta_diaria;

        return $venta > 0 ? round($this->stock / $venta, 1) : null;
    }

    /* ------------------------------------------------------------------
     |  Descuentos y promociones
     |  El precio de lista (precio_venta) no se toca: la promoción vigente que deja el precio más bajo
     |  se aplica encima. La disponibilidad (verde / amarillo / rojo) es independiente de las ofertas.
     | ------------------------------------------------------------------ */

    public function promociones()
    {
        return $this->belongsToMany(Promocion::class, 'promocion_producto', 'producto_id', 'promocion_id');
    }

    public function cupones()
    {
        return $this->belongsToMany(Cupon::class, 'cupon_producto', 'producto_id', 'cupon_id');
    }

    private ?array $infoPrecio = null;

    /**
     * Precio de lista, precio final y promoción aplicada.
     *
     * @return array{lista: float, final: float, promocion: ?Promocion, porcentaje: int, ahorro: float, en_oferta: bool}
     */
    public function precioInfo(): array
    {
        if ($this->infoPrecio !== null) {
            return $this->infoPrecio;
        }

        $lista = (float) $this->precio_venta;
        $promociones = $this->relationLoaded('promociones') ? $this->promociones : $this->promociones()->get();

        $mejor = null;
        $final = $lista;

        foreach ($promociones as $promocion) {
            if (! $promocion->esVigente()) {
                continue;
            }

            $candidato = $promocion->aplicar($lista);

            if ($candidato < $final) {
                $final = $candidato;
                $mejor = $promocion;
            }
        }

        $ahorro = round($lista - $final, 2);

        return $this->infoPrecio = [
            'lista' => $lista,
            'final' => $final,
            'promocion' => $mejor,
            'porcentaje' => $lista > 0 && $mejor ? (int) round($ahorro / $lista * 100) : 0,
            'ahorro' => $ahorro,
            'en_oferta' => $mejor !== null,
        ];
    }

    public function precioFinal(): float
    {
        return $this->precioInfo()['final'];
    }

    public function enOferta(): bool
    {
        return $this->precioInfo()['en_oferta'];
    }

    /** Productos con una promoción vigente de la clase indicada (descuento | promocion). */
    public function scopeConOferta($query, ?string $clase = null)
    {
        return $query->whereHas('promociones', function ($q) use ($clase) {
            $q->vigentes();
            if ($clase) {
                $q->where('clase', $clase);
            }
        });
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class)->withTrashed();
    }

    public function imagenes()
    {
        return $this->hasMany(ProductoImagen::class);
    }

    /**
     * URL de la foto número $indice (0 = principal). Si no existe, devuelve la imagen predeterminada
     * para que nunca aparezca una imagen rota. Usa la relación "imagenes" (cárgala con with()).
     */
    public function urlImagen(int $indice = 0): string
    {
        $ruta = $this->imagenes->values()->get($indice)?->imagen;

        return $ruta ? asset('storage/' . $ruta) : asset('img/sin-foto.svg');
    }

    public function tieneSegundaImagen(): bool
    {
        return $this->imagenes->count() > 1;
    }

    /** "Nuevo" = incorporado al catálogo en los últimos 30 días (según su fecha de creación real). */
    public function esNuevo(int $dias = 30): bool
    {
        return $this->created_at && $this->created_at->gte(now()->subDays($dias));
    }

    public function favoritos()
    {
        return $this->hasMany(ProductoFavorito::class, 'producto_id');
    }

    public function carritos()
    {
        return $this->hasMany(Carrito::class, 'producto_id');
    }

    public function costos()
    {
        return $this->hasMany(ProductoCosto::class);
    }

    /* ------------------------------------------------------------------
     |  Cálculo de precios (todas las formulas viven en App\Services\CostoService)
     |  Costo unitario (F8) = precio de compra x (1 + factor de gastos) + costos adicionales por unidad
     |  Precio de venta (F9) = costo unitario / (1 - m)   [m = margen sobre el precio de venta]
     |  Se redondea solo al final, a 2 decimales.
     |
     |  factor_gastos = gastos de viaje + fijos repartidos del último período en que se compró el
     |  producto (ver App\Services\RepartoGastos). Sin compras en un período, es 0.
     | ------------------------------------------------------------------ */

    public function getCostosAdicionalesAttribute(): float
    {
        return round((float) $this->costos->sum('monto'), 2);
    }

    /** Costo sin redondear: es el que se usa para calcular el precio. */
    private function costoTotalExacto(): float
    {
        return CostoService::costoUnitario((float) $this->precio_compra, (float) $this->factor_gastos, (float) $this->costos_adicionales);
    }

    /** Costo para mostrar y para guardar en cada venta / movimiento (2 decimales). */
    public function getCostoTotalAttribute(): float
    {
        return CostoService::redondear($this->costoTotalExacto());
    }

    /**
     * Toma el factor de gastos del último período (por fecha) en que se compró el producto.
     * Sin compras con período, el factor es 0.
     */
    public function sincronizarFactorGastos(): void
    {
        $periodo = DB::table('compra_detalles')
            ->join('compras', 'compras.id', '=', 'compra_detalles.compra_id')
            ->join('periodos', 'periodos.id', '=', 'compras.periodo_id')
            ->where('compra_detalles.producto_id', $this->id)
            ->orderByDesc('periodos.fecha_inicio')
            ->orderByDesc('periodos.id')
            ->first(['periodos.factor_viaje', 'periodos.factor_fijo']);

        $factor = $periodo ? round((float) $periodo->factor_viaje + (float) $periodo->factor_fijo, 8) : 0.0;

        if (abs($factor - (float) $this->factor_gastos) > 1e-9) {
            $this->factor_gastos = $factor;
            $this->save();
        }
    }

    /** % de ganancia que se aplica: el propio del producto o, si no tiene, el global. */
    public function porcentajeAplicado(?Ajuste $ajuste = null): float
    {
        if ($this->porcentaje_ganancia !== null) {
            return (float) $this->porcentaje_ganancia;
        }

        $ajuste ??= Ajuste::first();

        return (float) ($ajuste->porcentaje_ganancia ?? 0);
    }

    /** Costo unitario con 4 decimales: es el que se guarda en cada venta para que la utilidad histórica no se desvíe por centavos. */
    public function costoParaVenta(): float
    {
        return round($this->costoTotalExacto(), 4);
    }

    /** True si vender a este precio deja menos que el costo unitario (se pierde plata). */
    public function precioBajoCosto(float $precio): bool
    {
        return $precio + 0.005 < $this->costoTotalExacto();
    }

    /**
     * Precio de venta (F9): costo unitario / (1 - m), con 2 decimales.
     * El % propio del producto manda sobre el global (sirve para subir el margen de ciertos productos).
     *
     * @throws \DomainException si el margen no esta entre 0 y 99.99 %
     */
    public function calcularPrecioVenta(?Ajuste $ajuste = null): float
    {
        return CostoService::precioVenta($this->costoTotalExacto(), $this->porcentajeAplicado($ajuste) / 100);
    }

    /* ------------------------------------------------------------------
     |  Disponibilidad en la tienda
     |  Disponible = con stock.  Agotado = stock en 0.  Retirado = borrado lógico.
     | ------------------------------------------------------------------ */

    public function scopeDisponibles($query)
    {
        return $query->where('stock', '>', 0);
    }

    /** Productos que ya no se pueden comprar: agotados o retirados (incluye los borrados lógicamente). */
    public function scopeAgotadosORetirados($query)
    {
        return $query->withTrashed()->where(function ($q) {
            $q->where('stock', '<=', 0)->orWhereNotNull('deleted_at');
        });
    }

    public function estaRetirado(): bool
    {
        return $this->trashed();
    }

    public function estaAgotado(): bool
    {
        return $this->stock <= 0;
    }

    public function estaDisponible(): bool
    {
        return ! $this->trashed() && $this->stock > 0;
    }

    /** Recalcula y guarda el precio de venta (vuelve a leer los costos de la base de datos). */
    public function recalcularPrecio(?Ajuste $ajuste = null): void
    {
        $this->load('costos');
        $this->precio_venta = $this->calcularPrecioVenta($ajuste);
        $this->save();
    }
}
