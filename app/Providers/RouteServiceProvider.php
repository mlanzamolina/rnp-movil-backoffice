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

        // RNP MÓVIL: el límite es por teléfono cuando hay sesión de dispositivo, y por IP cuando no.
        $porInstalacionEIp = fn (string $nombre) => function (Request $request) use ($nombre) {
            [$inst, $ip] = config("movil.limites.$nombre");

            // Con sesión válida la identidad es el `sub` del token (no el encabezado: omitirlo o
            // cambiarlo no libra del límite a quien reutiliza un token). No se suma límite por IP:
            // muchos teléfonos legítimos comparten una IP de salida (oficina del RNP, operador).
            $deSesion = $this->instalacionDeSesion($request);
            if ($deSesion !== null) {
                return [Limit::perMinute($inst)->by('inst:' . $deSesion)];
            }

            // Sin sesión (versiones anteriores de la app, creación de sesión) no hay identidad
            // confiable del teléfono: el freno es la IP. X-Instalacion-Id lo declara el cliente y
            // solo agrega un límite más; no reemplaza al de IP.
            $limites = [Limit::perMinute($ip)->by('ip:' . $request->ip())];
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
            $sub = 'inst:' . ($this->instalacionDeSesion($request) ?: $request->header('X-Instalacion-Id') ?: $request->ip());
            return [Limit::perMinute($minuto)->by($sub), Limit::perHour($hora)->by('h:' . $sub)];
        });
    }
}
