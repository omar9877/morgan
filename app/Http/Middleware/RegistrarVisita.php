<?php

namespace App\Http\Middleware;

use App\Models\Visita;
use App\Support\Ubicaciones;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cuenta una visita por visitante y por día en la tienda pública, con el lugar desde donde nos visita:
 *   1. la ubicación del perfil del cliente (si inició sesión);
 *   2. la que el visitante eligió en "¿Desde dónde nos visitas?";
 *   3. el país que informa la red (Cloudflare u otro proxy), cuando existe;
 *   4. si no hay nada: "Sin especificar".
 * No se guardan IP ni datos personales. Nunca interrumpe la navegación si algo falla.
 */
class RegistrarVisita
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $this->registrar($request, $response);
        } catch (\Throwable $e) {
            Log::debug('No se pudo registrar la visita', ['error' => $e->getMessage()]);
        }

        return $response;
    }

    private function registrar(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax() || $response->getStatusCode() !== 200) {
            return;
        }

        if (GuardPorArea::esAreaPersonal($request) || $request->is('storage/*', 'assets/*', 'up', 'logo-icono', 'favicon.ico', 'productos/buscar-rapido', 'ubicacion*', 'recibo/*')) {
            return;
        }

        if (! $request->hasSession() || Auth::guard('personal')->check()) {
            return;
        }

        if (preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget|facebookexternalhit|headless/i', (string) $request->userAgent())) {
            return;
        }

        $hoy = now()->toDateString();
        $sesion = $request->session();

        if ($sesion->get('visita_fecha') === $hoy) {
            return;
        }

        [$pais, $departamento, $origen] = self::ubicacionActual($request);

        $usuario = Auth::guard('web')->user();

        Visita::firstOrCreate(
            ['fecha' => $hoy, 'sesion' => hash('sha256', $sesion->getId())],
            ['pais' => $pais, 'departamento' => $departamento, 'usuario_id' => $usuario?->id, 'origen' => $origen]
        );

        $sesion->put('visita_fecha', $hoy);
    }

    /** @return array{0: ?string, 1: ?string, 2: string} país, departamento y de dónde salió el dato */
    public static function ubicacionActual(Request $request): array
    {
        $usuario = Auth::guard('web')->user();

        if ($usuario && ($usuario->pais || $usuario->departamento)) {
            return [$usuario->pais ?: Ubicaciones::BASE, $usuario->departamento, 'perfil'];
        }

        $elegida = Ubicaciones::separar($request->session()->get('ubicacion') ?: $request->cookie('strike_ubicacion'));

        if ($elegida) {
            return [$elegida['pais'], $elegida['departamento'], 'declarada'];
        }

        $red = strtoupper((string) ($request->header('CF-IPCountry') ?: $request->header('X-Country-Code')));

        if (preg_match('/^[A-Z]{2}$/', $red) && isset(Ubicaciones::paises()[$red])) {
            return [$red, null, 'red'];
        }

        return [null, null, 'desconocida'];
    }
}
