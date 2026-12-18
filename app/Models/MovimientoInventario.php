<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';

    // Tipos de movimiento
    public const INICIAL = 'inventario_inicial';
    public const COMPRA = 'compra';
    public const VENTA = 'venta';
    public const CANCELACION = 'cancelacion';               // pedido rechazado o vencido: el stock vuelve
    public const DEVOLUCION_CLIENTE = 'devolucion_cliente';
    public const MERMA_DEVOLUCION = 'merma_devolucion';     // devuelto dañado: no vuelve al stock, es pérdida
    public const AJUSTE = 'ajuste';
    public const MERMA = 'merma';                           // producto dañado, perdido o vencido

    public const TIPOS = [
        self::INICIAL => 'Inventario inicial',
        self::COMPRA => 'Compra / reposición',
        self::VENTA => 'Venta',
        self::CANCELACION => 'Pedido cancelado',
        self::DEVOLUCION_CLIENTE => 'Devolución de cliente',
        self::MERMA_DEVOLUCION => 'Devolución dañada (pérdida)',
        self::AJUSTE => 'Ajuste manual',
        self::MERMA => 'Merma / pérdida',
    ];

    public const TIPOS_PERDIDA = [self::MERMA, self::MERMA_DEVOLUCION];

    protected $fillable = [
        'producto_id', 'tipo', 'cantidad', 'unidades', 'stock_antes', 'stock_despues',
        'costo_unitario', 'motivo', 'origen_tipo', 'origen_id', 'usuario_id',
    ];

    protected function casts(): array
    {
        return ['costo_unitario' => 'decimal:2'];
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class)->withTrashed();
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id')->withTrashed();
    }

    public function etiqueta(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }
}
