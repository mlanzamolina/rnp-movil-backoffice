<?php

namespace App\Http\Middleware;

use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Movil\SesionDispositivo;
use App\Services\Movil\SesionException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Medida 2A: exige Authorization: Bearer <tokenSesion>.
 * Parámetro = nivel (A, B, C). En modo observación solo registra; en estricto bloquea.
 * Uso en rutas: 'sesion:A'.
 */
class VerificarSesion
{
    public function __construct(private readonly SesionDispositivo $sesiones)
    {
    }

    public function handle(Request $request, Closure $next, string $nivel = 'A')
    {
        // Clientes sin app móvil (kioskos, web) identificados por su API key.
        if (in_array($request->attributes->get('api_key_app'), config('movil.exentos_sesion'), true)) {
            return $next($request);
        }

        try {
            $payload = $this->sesiones->verificar($request->bearerToken());

            if (version_compare((string) ($payload->ver ?? '0'), (string) config('movil.version_minima'), '<')) {
                throw new SesionException('ACTUALIZAR_APP', 'Debe actualizar la aplicación.', 426);
            }
            // El encabezado que usa el throttle debe ser el mismo de la sesión.
            $instalacion = $request->header('X-Instalacion-Id');
            if ($instalacion !== null && $instalacion !== ($payload->sub ?? null)) {
                throw new SesionException('SESION_INVALIDA', 'Sesión inválida.', 401);
            }

            $request->attributes->set('dispositivo', $payload);
        } catch (SesionException $e) {
            if (!config("movil.estricto.$nivel")) {
                // Sin token es lo normal durante la transición y ya consta en apilogs;
                // aquí solo interesan los tokens que sí vinieron y fallaron.
                if ($e->codigo !== 'SESION_REQUERIDA') {
                    Log::warning('sesion_faltante', [
                        'codigo' => $e->codigo,
                        'ruta' => $request->path(),
                        'ip' => $request->ip(),
                        'app' => $request->attributes->get('api_key_app'),
                    ]);
                }

                return $next($request);
            }

            return ApiHelpers::codigo($e->http, $e->codigo, $e->getMessage());
        }

        return $next($request);
    }
}
