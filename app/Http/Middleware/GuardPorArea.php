<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Separa las identidades del sistema en dos entornos:
 *
 *  - Entorno INTERNO (personal): /admin, /home, /login, /password/*...  -> guard 'personal'
 *  - Entorno PÚBLICO (clientes): tienda, carrito, pedidos...            -> guard 'web'
 *
 * Los dos guards usan la misma tabla de usuarios, pero guardan su identidad en claves de sesión distintas.
 * Así, un trabajador con sesión en el panel NO se convierte en cliente al visitar la tienda, y un cliente
 * conectado nunca interfiere con el login del personal. Cada navegador/dispositivo conserva su sesión propia,
 * por lo que todo el personal puede estar conectado a la vez desde sus equipos.
 */
class GuardPorArea
{
    public function handle(Request $request, Closure $next): Response
    {
        if (self::esAreaPersonal($request)) {
            // Todo el código del panel (Auth::user(), @can, can:..., auth) usa ahora el guard del personal
            Auth::shouldUse('personal');
        }

        return $next($request);
    }

    public static function esAreaPersonal(Request $request): bool
    {
        return $request->is(
            'admin', 'admin/*',
            'home',
            'login', 'register',
            'password/*', 'email/*'
        );
    }
}
