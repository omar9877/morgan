<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Recibo comercial de una venta pagada. NO es una factura fiscal.
 * El contenido (productos, precios, datos del negocio) se guarda tal como estaba al emitirlo,
 * así que un cambio de precio posterior no altera el recibo.
 */
class Recibo extends Model
{
    protected $table = 'recibos';

    protected $fillable = [
        'numero', 'orden_id', 'usuario_id', 'total', 'divisa', 'metodo_pago',
        'transaccion_id', 'emitido_at', 'datos', 'pdf_path',
    ];

    protected function casts(): array
    {
        return ['total' => 'decimal:2', 'emitido_at' => 'datetime', 'datos' => 'array'];
    }

    public static function numeroPara(int $ordenId): string
    {
        return 'REC-' . str_pad((string) $ordenId, 6, '0', STR_PAD_LEFT);
    }

    public function orden()
    {
        return $this->belongsTo(Orden::class, 'orden_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id')->withTrashed();
    }

    public function envios()
    {
        return $this->hasMany(EnvioRecibo::class, 'recibo_id');
    }

    public function ultimoEnvio(string $canal): ?EnvioRecibo
    {
        return $this->envios->where('canal', $canal)->sortByDesc('id')->first();
    }

    public function nombreArchivo(): string
    {
        return 'Recibo-' . $this->numero . '.pdf';
    }
}
