<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja entrar al panel de administración solo a usuarios que tengan
 * algún rol distinto de CLIENTE (SUPER ADMIN, vendedor, etc.).
 */
class SoloPersonal
{
    public function handle(Request $request, Closure $next): Response
    {
        // Identidad del personal (guard 'personal'): nunca la de un cliente de la tienda
        if (! self::esPersonal($request->user('personal'))) {
            abort(403, 'No tienes permiso para entrar al panel de administración.');
        }

        return $next($request);
    }

    /** Un usuario es del personal si tiene algún rol distinto de CLIENTE. */
    public static function esPersonal($usuario): bool
    {
        return $usuario
            && $usuario->roles->pluck('name')->reject(fn ($rol) => $rol === 'CLIENTE')->isNotEmpty();
    }
}
