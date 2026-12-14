<?php

namespace App\Providers;

use App\Services\Movil\SesionDispositivo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Throwable;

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

    /** `sub` del token de sesión, si viene y es válido. El throttle corre antes que el middleware `sesion`. */
    private function instalacionDeSesion(Request $request): ?string
    {
        $token = $request->bearerToken();
        if (!$token) {
            return null;
        }

        try {
            $sub = app(SesionDispositivo::class)->verificar($token)->sub ?? null;

            return is_string($sub) && $sub !== '' ? mb_substr($sub, 0, 64) : null;
        } catch (Throwable) {
            return null; // token inválido o vencido: lo rechaza `sesion`; aquí cuenta el encabezado
        }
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
            // Con sesión válida manda el `sub` del token y no el encabezado: omitirlo o cambiarlo
            // no libra del límite por instalación a quien reutiliza un token fuera de la app.
            $instalacion = $this->instalacionDeSesion($request)
                ?? mb_substr((string) $request->header('X-Instalacion-Id'), 0, 64);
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
            $sub = 'inst:' . ($this->instalacionDeSesion($request) ?: $request->header('X-Instalacion-Id') ?: $request->ip());
            return [Limit::perMinute($minuto)->by($sub), Limit::perHour($hora)->by('h:' . $sub)];
        });
    }
}
