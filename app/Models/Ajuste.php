<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ajuste extends Model
{
    protected $fillable = [
        'nombre',
        'descripcion',
        'sucursal',
        'direccion',
        'telefono',
        'logo',
        'imagen_login',
        'qr_pago',
        'email',
        'divisa',
        'porcentaje_ganancia',
        'tipo_cambio',
        'pagina_web',
        'whatsapp',
        'whatsapp_mensaje',
    ];

    protected function casts(): array
    {
        return [
            'porcentaje_ganancia' => 'decimal:2',
            'tipo_cambio' => 'decimal:4',
        ];
    }

    /**
     * URL de la imagen del QR de pago.
     * Usa el QR subido en Ajustes; si todavía no hay ninguno, usa el archivo fijo
     * public/img/qr-pago.png (el que ya tenías) para que la tienda siga funcionando.
     * Devuelve null si no hay ningún QR disponible.
     */
    public function qrUrl(): ?string
    {
        if ($this->qr_pago) {
            return asset('storage/' . $this->qr_pago);
        }

        return file_exists(public_path('img/qr-pago.png')) ? asset('img/qr-pago.png') : null;
    }

    /**
     * Convierte lo que se escribió en Ajustes en un enlace seguro de WhatsApp.
     * Acepta un número (con código de país; si trae 8 dígitos se agrega el de Bolivia, 591)
     * o un enlace de wa.me / api.whatsapp.com / chat.whatsapp.com.
     * Devuelve null si el valor no es válido (así nunca se pinta un enlace raro en la tienda).
     */
    public static function enlaceWhatsapp(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        // Enlace pegado sin "https://" (ej. wa.me/59171234567): se completa
        if (preg_match('#^(wa\.me|api\.whatsapp\.com|chat\.whatsapp\.com)/#i', $valor)) {
            $valor = 'https://' . $valor;
        }

        // Enlace completo: solo dominios oficiales de WhatsApp, sin usuario/clave ni caracteres raros
        if (preg_match('#^https?://#i', $valor)) {
            if (preg_match('/[\s<>"\'\\\\]/', $valor)) {
                return null;
            }

            $partes = parse_url($valor);
            $host = strtolower($partes['host'] ?? '');

            if (isset($partes['user']) || isset($partes['pass']) || isset($partes['port'])) {
                return null;
            }

            if (! in_array($host, ['wa.me', 'api.whatsapp.com', 'chat.whatsapp.com'], true)) {
                return null;
            }

            return preg_replace('#^http://#i', 'https://', $valor);
        }

        // Número: solo dígitos y los separadores habituales (+ espacios - ( ) .)
        if (! preg_match('/^\+?[\d\s\-().]+$/', $valor)) {
            return null;
        }

        $digitos = preg_replace('/\D+/', '', $valor);

        if (strlen($digitos) === 8) {
            $digitos = '591' . $digitos;
        }

        if (strlen($digitos) < 10 || strlen($digitos) > 15) {
            return null;
        }

        return 'https://wa.me/' . $digitos;
    }

    /** Enlace final del botón de WhatsApp (con el mensaje inicial si corresponde), o null si no hay. */
    public function whatsappUrl(): ?string
    {
        $enlace = self::enlaceWhatsapp($this->whatsapp);

        if ($enlace === null) {
            return null;
        }

        $mensaje = trim((string) $this->whatsapp_mensaje);

        if ($mensaje !== '' && str_starts_with($enlace, 'https://wa.me/') && ! str_contains($enlace, '?')) {
            $enlace .= '?text=' . rawurlencode($mensaje);
        }

        return $enlace;
    }

    /** Convierte un monto de la moneda base a dólares con el tipo de cambio configurado. */
    public function aUsd(float|string|null $monto): float
    {
        $tipoCambio = (float) $this->tipo_cambio;

        return $tipoCambio > 0 ? round((float) $monto / $tipoCambio, 2) : 0.0;
    }

    /** True cuando ya se configuró un tipo de cambio distinto de 1 (si no, no se muestra USD). */
    public function tieneTipoCambio(): bool
    {
        return (float) $this->tipo_cambio > 0 && (float) $this->tipo_cambio != 1.0;
    }
}
