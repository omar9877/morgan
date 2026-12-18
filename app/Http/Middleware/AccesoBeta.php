<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Versión beta privada: si BETA_CLAVE tiene valor en el .env, solo entra quien conozca el enlace
 * Y escriba el código de acceso (una vez por navegador). Sin BETA_CLAVE el sitio es público.
 * También pide a los buscadores que no lo indexen mientras la beta esté activa.
 */
class AccesoBeta
{
    public function handle(Request $request, Closure $next): Response
    {
        $clave = (string) config('tienda.beta_clave');

        if ($clave === '') {
            return $next($request);
        }

        $permitido = $request->is('up', 'beta-acceso')
            || hash_equals(hash('sha256', $clave), (string) $request->session()->get('beta_ok'));

        if (! $permitido) {
            if ($request->isMethod('GET')) {
                $request->session()->put('beta_destino', $request->fullUrl());
            }

            return redirect()->route('beta.acceso');
        }

        $respuesta = $next($request);
        $respuesta->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $respuesta;
    }

    /** Valida el código escrito por el visitante. */
    public static function codigoValido(?string $codigo): bool
    {
        $clave = (string) config('tienda.beta_clave');

        return $clave !== '' && hash_equals($clave, (string) $codigo);
    }
}
