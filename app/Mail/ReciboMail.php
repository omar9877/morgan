<?php

namespace App\Mail;

use App\Models\Recibo;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Confirmación de compra con el recibo en PDF adjunto y un enlace seguro para consultarlo. */
class ReciboMail extends Mailable
{
    public function __construct(public Recibo $recibo, public string $enlace, public ?string $pdf = null)
    {
    }

    public function envelope(): Envelope
    {
        $tienda = $this->recibo->datos['negocio']['nombre'] ?? config('app.name');

        return new Envelope(subject: "Tu recibo {$this->recibo->numero} - {$tienda}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.recibo', with: ['recibo' => $this->recibo, 'd' => $this->recibo->datos, 'enlace' => $this->enlace]);
    }

    public function attachments(): array
    {
        if ($this->pdf === null) {
            return [];
        }

        return [Attachment::fromData(fn () => $this->pdf, $this->recibo->nombreArchivo())->withMime('application/pdf')];
    }
}
