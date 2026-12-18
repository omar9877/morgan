<?php

namespace App\Http\Middleware;

use App\Models\Bitacora;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bitácora automática: registra quién hizo qué en el panel (crear, editar, eliminar, confirmar...).
 * Solo guarda acciones que se completaron; nunca guarda contraseñas ni el contenido de los formularios.
 */
class RegistrarActividad
{
    private const ACCIONES = [
        'store' => 'Creó', 'update' => 'Editó', 'destroy' => 'Eliminó', 'restore' => 'Restauró',
        'confirmar' => 'Confirmó el pago de', 'rechazar' => 'Rechazó el pago de', 'estado' => 'Cambió el estado de',
        'recalcular' => 'Recalculó precios en', 'ajustar' => 'Ajustó el stock en', 'merma' => 'Registró una merma en',
        'anular' => 'Anuló', 'devolucion' => 'Registró una devolución en', 'leer' => 'Marcó como leída', 'resolver' => 'Resolvió',
        'sincronizar' => 'Recalculó las alertas de', 'alternar' => 'Activó o pausó', 'upload_imagen' => 'Subió una imagen a', 'destroy_imagen' => 'Eliminó una imagen de',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true) || ! Auth::check()) {
                return $response;
            }

            if ($response->getStatusCode() >= 400) {
                return $response;
            }

            // Una redirección con errores de validación no es una acción completada
            if ($response->isRedirection() && $request->hasSession()) {
                $errores = $request->session()->get('errors');
                if ($errores && method_exists($errores, 'any') && $errores->any()) {
                    return $response;
                }
            }

            $ruta = $request->route();
            $nombre = $ruta?->getName() ?? $request->path();
            $partes = explode('.', $nombre);
            $modulo = $partes[1] ?? $partes[0];
            $accion = end($partes);

            $parametros = collect($ruta?->parameters() ?? [])
                ->filter(fn ($v) => is_scalar($v))
                ->map(fn ($v, $k) => "{$k} #{$v}")
                ->implode(', ');

            Bitacora::create([
                'usuario_id' => Auth::id(),
                'modulo' => $modulo,
                'accion' => self::ACCIONES[$accion] ?? $accion,
                'descripcion' => trim(($parametros !== '' ? $parametros : '')),
                'ruta' => $nombre,
                'metodo' => $request->method(),
                'ip' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            // La bitácora nunca debe romper la acción del usuario
            Log::warning('No se pudo escribir la bitácora', ['error' => $e->getMessage()]);
        }

        return $response;
    }
}
