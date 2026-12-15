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

        // RNP MÓVIL: el límite es por teléfono. La identidad confiable es el `sub` de la sesión de
        // dispositivo (atestada y, con firma por petición, atada a la llave del teléfono).
        //
        // El límite por IP es opcional y va en 0 (apagado): el servidor está detrás de un
        // balanceador y ve la misma IP para todos, así que sería un cupo compartido por todo el
        // país. Frenar por IP a quien aún no tiene sesión le corresponde al balanceador.
        $porInstalacionEIp = fn (string $nombre) => function (Request $request) use ($nombre) {
            [$inst, $ip] = config("movil.limites.$nombre");

            // Con sesión válida manda el `sub` del token y no el encabezado: omitirlo o cambiarlo
            // no libra del límite a quien reutiliza un token.
            $deSesion = $this->instalacionDeSesion($request);
            if ($deSesion !== null) {
                return $inst > 0 ? [Limit::perMinute($inst)->by('inst:' . $deSesion)] : Limit::none();
            }

            // Sin sesión (crear la sesión, o modo observación) la instalación la declara el
            // cliente: sirve contra una app que se queda reintentando, no contra un atacante.
            $limites = [];
            if ($ip > 0) {
                $limites[] = Limit::perMinute($ip)->by('ip:' . $request->ip());
            }
            $instalacion = mb_substr((string) ($request->header('X-Instalacion-Id') ?: $request->input('instalacionId')), 0, 64);
            if ($instalacion !== '' && $inst > 0) {
                $limites[] = Limit::perMinute($inst)->by('inst:' . $instalacion);
            }

            return $limites ?: Limit::none();
        };
        foreach (['nivel-a', 'nivel-b', 'nivel-c', 'sesion'] as $nombre) {
            RateLimiter::for($nombre, $porInstalacionEIp($nombre));
        }
        RateLimiter::for('desafio', fn (Request $request) => ($porMinuto = (int) config('movil.limites.desafio')) > 0
            ? Limit::perMinute($porMinuto)->by('ip:' . $request->ip())
            : Limit::none());
        RateLimiter::for('token', function (Request $request) {
            [$minuto, $hora] = config('movil.limites.token');
            $sub = 'inst:' . ($this->instalacionDeSesion($request) ?: $request->header('X-Instalacion-Id') ?: $request->ip());
            return [Limit::perMinute($minuto)->by($sub), Limit::perHour($hora)->by('h:' . $sub)];
        });
    }
}
