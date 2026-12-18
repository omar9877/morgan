<?php

namespace App\Providers;

use App\Models\Alerta;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // En producción con dominio https, todos los enlaces (recibos firmados, pagos) salen con https
        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // SUPER ADMIN puede todo, sin necesidad de asignarle cada permiso
        Gate::before(fn ($usuario) => $usuario && $usuario->hasRole('SUPER ADMIN') ? true : null);

        // Contador de alertas en el menú del panel
        View::composer('layouts.admin', function ($vista) {
            $pendientes = 0;
            $urgentes = 0;
            try {
                $pendientes = Alerta::activas()->whereNull('leida_at')->count();
                $urgentes = Alerta::activas()->where('prioridad', 'alta')->count();
            } catch (\Throwable $e) {
                // las tablas aún no existen (antes de migrar)
            }
            $vista->with('alertas_sin_leer', $pendientes)->with('alertas_urgentes', $urgentes);
        });
    }
}
