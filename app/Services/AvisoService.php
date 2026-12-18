<?php

namespace App\Services;

use App\Models\Aviso;

/** Notificaciones dentro de la tienda para el cliente. */
class AvisoService
{
    public function crear(?int $usuarioId, string $tipo, string $titulo, ?string $mensaje = null, ?string $url = null): ?Aviso
    {
        // Las ventas de mostrador no tienen cuenta de cliente
        if (! $usuarioId) {
            return null;
        }

        return Aviso::create([
            'usuario_id' => $usuarioId,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'url' => $url,
        ]);
    }
}
