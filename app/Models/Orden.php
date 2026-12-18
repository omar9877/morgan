<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Orden extends Model
{
    protected $table = 'ordens';

    // estado_pago (PayPal ya guarda COMPLETED al cobrar)
    public const PAGO_PENDIENTE = 'PENDIENTE';
    public const PAGO_COMPLETADO = 'COMPLETED';
    public const PAGO_RECHAZADO = 'RECHAZADO';

    public const ESTADO_DEVUELTA = 'Devuelta';

    /** Nota que se guarda cuando un pedido sin pago verificado vence. */
    public const NOTA_VENCIDO = 'El pedido venció sin que se verificara el pago.';

    // estado_orden que el personal puede asignar a una orden ya pagada
    public const ESTADOS_ORDEN = ['Procesando', 'Enviada', 'Entregada'];

    protected $fillable = [
        'usuario_id',
        'total',
        'divisa',
        'metodo_pago',
        'tipo_cambio',
        'estado_pago',
        'estado_orden',
        'transaccion_id',
        'direccion_envio',
        'verificado_por',
        'verificado_at',
        'nota_admin',
        'total_base',
        'pagado_at',
        'origen',
        'cliente_nombre',
        'monto_pagado',
        'comprobante',
        'vence_at',
        'registrado_por',
        'fecha_pago',
        'comprobante_subido_at',
        'pais',
        'departamento',
        'cupon_id',
        'cupon_codigo',
        'descuento_total',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'tipo_cambio' => 'decimal:4',
            'total_base' => 'decimal:2',
            'monto_pagado' => 'decimal:2',
            'verificado_at' => 'datetime',
            'pagado_at' => 'datetime',
            'vence_at' => 'datetime',
            'fecha_pago' => 'date',
            'comprobante_subido_at' => 'datetime',
            'descuento_total' => 'decimal:2',
        ];
    }

    public function usuario()
    {
        // Las ventas de mostrador no tienen cuenta de cliente
        return $this->belongsTo(User::class, 'usuario_id')->withDefault(function ($usuario, $orden) {
            $usuario->name = $orden->cliente_nombre ?: 'Cliente de mostrador';
            $usuario->email = null;
        });
    }

    /** Destino del pedido: "La Paz, Bolivia" o "Perú". */
    public function destinoTexto(): string
    {
        return \App\Support\Ubicaciones::texto($this->pais, $this->departamento);
    }

    public function devoluciones()
    {
        return $this->hasMany(Devolucion::class, 'orden_id');
    }

    /** Ventas reales: pagadas y no canceladas. */
    public function scopeVendidas($query)
    {
        return $query->where('estado_pago', self::PAGO_COMPLETADO)
            ->where('estado_orden', '!=', 'Cancelada');
    }

    public function esMostrador(): bool
    {
        return $this->origen === 'mostrador';
    }

    public function totalBase(): float
    {
        return (float) ($this->total_base ?? $this->total);
    }

    /** Cuenta financiera a la que entra el dinero según el método de pago. */
    public static function tipoCuentaPorMetodo(string $metodo): string
    {
        return match (strtoupper($metodo)) {
            'PAYPAL', 'TARJETA' => 'paypal', // la tarjeta se cobra a través de PayPal: el dinero entra a esa cuenta
            'EFECTIVO' => 'efectivo',
            default => 'banco',
        };
    }

    public function verificador()
    {
        return $this->belongsTo(User::class, 'verificado_por')->withTrashed();
    }

    public function detalles()
    {
        return $this->hasMany(DetalleOrden::class, 'orden_id');
    }

    public function recibo()
    {
        return $this->hasOne(Recibo::class, 'orden_id');
    }

    public function vencido(): bool
    {
        return $this->estado_pago === self::PAGO_RECHAZADO && $this->nota_admin === self::NOTA_VENCIDO;
    }

    /**
     * Estado del pago con los nombres que ve el cliente:
     * En verificación | Confirmado | Rechazado | Expirado | Reembolsado.
     * Subir una captura NO confirma nada: solo el personal pasa un pago a "Confirmado".
     *
     * @return array{0:string,1:string} etiqueta y clase de badge
     */
    public function estadoPagoCliente(): array
    {
        if ($this->estado_orden === self::ESTADO_DEVUELTA) {
            return ['Reembolsado', 'bg-dark'];
        }

        return match (true) {
            $this->estado_pago === self::PAGO_COMPLETADO => ['Confirmado', 'bg-success'],
            $this->vencido() => ['Expirado', 'bg-secondary'],
            $this->estado_pago === self::PAGO_RECHAZADO => ['Rechazado', 'bg-danger'],
            default => ['En verificación', 'bg-warning text-dark'],
        };
    }

    /**
     * Pasos del seguimiento: Pedido recibido, Pago confirmado, En preparación, Enviado, Entregado.
     * Se calculan solo con los estados que registra el personal.
     *
     * @return array{pasos: array<int, array{etiqueta:string, estado:string, fecha:?\Illuminate\Support\Carbon}>, cancelado: bool}
     */
    public function seguimiento(): array
    {
        $cancelado = $this->estado_orden === 'Cancelada' || $this->estado_pago === self::PAGO_RECHAZADO;
        $pagado = $this->estado_pago === self::PAGO_COMPLETADO;

        // índice del paso en curso (0..4); 5 = todo completado
        $actual = match (true) {
            ! $pagado => 0,
            $this->estado_orden === 'Entregada' => 5,
            $this->estado_orden === 'Enviada' => 3,
            default => 2,
        };

        $etiquetas = ['Pedido recibido', 'Pago confirmado', 'En preparación', 'Enviado', 'Entregado'];
        $fechas = [$this->created_at, $this->pagado_at, null, null, null];

        $pasos = [];
        foreach ($etiquetas as $i => $etiqueta) {
            $estado = $i < $actual ? 'hecho' : ($i === $actual ? 'actual' : 'pendiente');
            if ($cancelado && $i >= ($pagado ? $actual : 1)) {
                $estado = 'pendiente';
            }
            $pasos[] = ['etiqueta' => $etiqueta, 'estado' => $estado, 'fecha' => $fechas[$i] ?? null];
        }

        return ['pasos' => $pasos, 'cancelado' => $cancelado];
    }

    public function esQr(): bool
    {
        return $this->metodo_pago === 'QR';
    }

    /** Siguiente paso del envío para un pedido pagado (null si ya terminó o no está pagado). */
    public function siguienteEstado(): ?string
    {
        if ($this->estado_pago !== self::PAGO_COMPLETADO) {
            return null;
        }

        return match ($this->estado_orden) {
            'Procesando' => 'Enviada',
            'Enviada' => 'Entregada',
            default => null,
        };
    }

    public function esTarjeta(): bool
    {
        return strtoupper((string) $this->metodo_pago) === 'TARJETA';
    }

    /** Nombre del método de pago para mostrar. */
    public function etiquetaMetodo(): string
    {
        return match (strtoupper((string) $this->metodo_pago)) {
            'TARJETA' => 'Tarjeta',
            'PAYPAL' => 'PayPal',
            'QR' => 'QR',
            default => (string) $this->metodo_pago,
        };
    }

    public function pagoPendiente(): bool
    {
        return $this->estado_pago === self::PAGO_PENDIENTE;
    }

    public function etiquetaPago(): string
    {
        return match ($this->estado_pago) {
            self::PAGO_PENDIENTE => 'Pendiente de verificación',
            self::PAGO_COMPLETADO => 'Pagado',
            self::PAGO_RECHAZADO => 'Rechazado',
            default => (string) $this->estado_pago,
        };
    }

    public function claseBadgePago(): string
    {
        return match ($this->estado_pago) {
            self::PAGO_PENDIENTE => 'bg-warning text-dark',
            self::PAGO_COMPLETADO => 'bg-success',
            self::PAGO_RECHAZADO => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function claseBadgeOrden(): string
    {
        return match ($this->estado_orden) {
            'Procesando' => 'bg-info text-dark',
            'Enviada' => 'bg-primary',
            'Entregada' => 'bg-success',
            'Cancelada' => 'bg-danger',
            'Devuelta' => 'bg-dark',
            default => 'bg-secondary',
        };
    }

    /**
     * Ganancia real de la orden en la moneda base: suma de (precio - costo) x cantidad.
     * Devuelve null si alguna línea no tiene costo guardado (órdenes anteriores a esta función).
     */
    public function ganancia(): ?float
    {
        $this->loadMissing('detalles');

        if ($this->detalles->isEmpty() || $this->detalles->contains(fn ($d) => $d->costo === null)) {
            return null;
        }

        return round($this->detalles->sum(fn ($d) => ((float) $d->precio - (float) $d->costo) * $d->cantidad), 2);
    }
}
