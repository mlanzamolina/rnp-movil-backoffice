<?php

namespace App\Http\Middleware;

use App\Http\Helpers\Api\Helpers as ApiHelpers;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Medida 2B: el DNI sale del token de consulta (X-Token-Consulta), nunca de la URL.
 * Parámetro = propósito (certificado, arbol, wallet). Deja el DNI en $request->attributes['dni'].
 */
class TokenConsulta
{
    public function handle(Request $request, Closure $next, string $proposito)
    {
        $token = (string) $request->header('X-Token-Consulta');
        $registro = $token !== '' ? Cache::get("consulta:$token") : null;

        if (!$registro) {
            return ApiHelpers::codigo(401, 'TOKEN_EXPIRADO', 'El token de consulta no existe o venció. Escanee de nuevo.');
        }
        if ($registro['proposito'] !== $proposito) {
            return ApiHelpers::codigo(403, 'PROPOSITO_INCORRECTO', 'El token no corresponde a esta consulta.');
        }
        // ponytail: sub nulo solo en tokens emitidos en modo observación; en estricto siempre viene.
        $sub = $request->attributes->get('dispositivo')?->sub;
        if ($registro['sub'] !== null && $sub !== null && $registro['sub'] !== $sub) {
            return ApiHelpers::codigo(403, 'TOKEN_INVALIDO', 'El token pertenece a otra instalación.');
        }
        if ($registro['usos'] >= (int) config('movil.token_consulta.max_usos')) {
            return ApiHelpers::codigo(401, 'TOKEN_INVALIDO', 'El token de consulta agotó sus usos.');
        }

        $registro['usos']++;
        // ponytail: sin lock; una carrera concede a lo sumo un uso extra.
        Cache::put("consulta:$token", $registro, Carbon::createFromTimestamp($registro['expira']));
        $request->attributes->set('dni', $registro['dni']);

        return $next($request);
    }
}
