<?php

namespace App\Http\Middleware;

use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Movil\FirmaPeticion;
use App\Services\Movil\SesionDispositivo;
use App\Services\Movil\SesionException;
use App\Services\Movil\UsoPlayIntegrity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Medida 2A: exige Authorization: Bearer <tokenSesion>.
 * Parámetro = nivel (A, B, C). En modo observación solo registra; en estricto bloquea.
 * Uso en rutas: 'sesion:A'.
 */
class VerificarSesion
{
    public function __construct(private readonly SesionDispositivo $sesiones, private readonly FirmaPeticion $firmas)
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

            // Medida 2C: la sesión quedó atada a una llave del teléfono y cada petición debe venir
            // firmada con ella. Así un token copiado a otra herramienta no sirve.
            if (!empty($payload->llave)) {
                try {
                    $this->firmas->verificar($request, (string) ($payload->plat ?? ''), (string) $payload->llave);
                } catch (SesionException $e) {
                    if (config('movil.firma.exigir')) {
                        throw $e;
                    }
                    // Observación: la petición pasa; el rechazo ya quedó en el log (firma_rechazada).
                    if ($e->codigo === 'FIRMA_REQUERIDA') {
                        Log::warning('firma_faltante', ['ruta' => $request->path(), 'ip' => $request->ip()]);
                    }
                }
            }

            $request->attributes->set('dispositivo', $payload);
        } catch (SesionException $e) {
            if ($e->codigo === 'SESION_REQUERIDA') {
                $this->registrarDiagnostico($request);
            }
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

    /**
     * Cuando la app no logra crear la sesión manda sus peticiones sin Bearer y con el código corto
     * del motivo en X-Diagnostico (docs/CODIGOS-DIAGNOSTICO.md de la app). Queda una línea por IP y
     * código al día, para ver desde el servidor los fallos que ocurren en el teléfono.
     */
    private function registrarDiagnostico(Request $request): void
    {
        $codigo = (string) $request->header('X-Diagnostico');
        if (!preg_match('/^E\d{3}(-\d{2})?$/', $codigo)) {
            return;
        }

        try {
            if (!Cache::add('diagnostico:' . now()->format('Ymd') . ':' . sha1($request->ip() . $codigo), 1, 86400)) {
                return;
            }
            Log::warning('sesion_no_creada', [
                'diagnostico' => $codigo,
                'instalacion' => mb_substr((string) $request->header('X-Instalacion-Id'), 0, 64),
                'ip' => $request->ip(),
            ]);
            // TOO_MANY_REQUESTS de Play Integrity: throttling del teléfono o cuota diaria del proyecto agotada.
            if ($codigo === 'E103-16') {
                UsoPlayIntegrity::registrarCuotaEnTelefono();
            }
        } catch (Throwable) {
            // El diagnóstico es informativo: nunca debe afectar la petición.
        }
    }
}
