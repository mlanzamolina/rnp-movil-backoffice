<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public const HOME = '/home';

    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));

            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));
        });
    }

    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // RNP MÓVIL: límite por instalación (X-Instalacion-Id) y por IP.
        // En modo estricto el middleware `sesion` exige que el encabezado coincida con el JWT.
        $porInstalacionEIp = fn (string $nombre) => function (Request $request) use ($nombre) {
            [$inst, $ip] = config("movil.limites.$nombre");
            $limites = [Limit::perMinute($ip)->by('ip:' . $request->ip())];
            // Las versiones de la app anteriores a la sesión no mandan X-Instalacion-Id: a esas solo
            // se les aplica el límite por IP, para no castigar con el límite por instalación (más bajo)
            // a todos los que comparten una misma IP de salida (operador, oficina, kiosko).
            $instalacion = mb_substr((string) $request->header('X-Instalacion-Id'), 0, 64);
            if ($instalacion !== '') {
                $limites[] = Limit::perMinute($inst)->by('inst:' . $instalacion);
            }

            return $limites;
        };
        foreach (['nivel-a', 'nivel-b', 'nivel-c', 'sesion'] as $nombre) {
            RateLimiter::for($nombre, $porInstalacionEIp($nombre));
        }
        RateLimiter::for('desafio', fn (Request $request) => Limit::perMinute(config('movil.limites.desafio'))->by('ip:' . $request->ip()));
        RateLimiter::for('token', function (Request $request) {
            [$minuto, $hora] = config('movil.limites.token');
            $sub = 'inst:' . ($request->header('X-Instalacion-Id') ?: $request->ip());
            return [Limit::perMinute($minuto)->by($sub), Limit::perHour($hora)->by('h:' . $sub)];
        });
    }
}
