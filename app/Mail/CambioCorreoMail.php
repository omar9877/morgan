<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Enlace para confirmar el nuevo correo de la cuenta. */
class CambioCorreoMail extends Mailable
{
    public function __construct(public string $nombre, public string $enlace, public string $tienda)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Confirma tu nuevo correo - {$this->tienda}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.cambio_correo');
    }
}
