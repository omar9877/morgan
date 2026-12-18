<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Entorno interno (personal) y público (clientes): identidades de sesión separadas (guards 'personal' y 'web')
        $middleware->append(\App\Http\Middleware\GuardPorArea::class);

        // Cuenta una visita por visitante y día, con su ubicación (estadísticas geográficas)
        $middleware->web(append: [\App\Http\Middleware\RegistrarVisita::class]);

        $middleware->alias([
            'personal' => \App\Http\Middleware\SoloPersonal::class,
            'bitacora' => \App\Http\Middleware\RegistrarActividad::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin*') || $request->is('home')) {
                return route('login');      // login de admin (el de Auth::routes)
            }

            return route('web.login');      // login de cliente
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();