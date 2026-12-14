<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Movil\SesionDispositivo;
use App\Services\Soap\RnpSoapClient;
use App\Services\Soap\SoapRequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/** Medida 2B: POST /api/v2/token. El servidor resuelve el DNI; la app recibe tokens opacos. */
class TokenConsultaController extends Controller
{
    public function emitir(Request $request, RnpSoapClient $soap): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'valorEscaneado' => 'required|string|max:300',
            'tipo' => 'required|in:qr,barras',
            'propositos' => 'required|array|min:1',
            'propositos.*' => 'in:certificado,arbol,wallet',
        ]);
        if ($v->fails()) {
            return ApiHelpers::codigo(400, 'VALOR_NO_VALIDO', $v->errors()->first());
        }

        try {
            // Misma resolución que obtenerIdentidadxCodigoBarras / validaciondni, con escape XML.
            $xml = $soap->call('qry_RecuperaDNIxQR', ['CodigoQR' => $request->input('valorEscaneado')]);
        } catch (SoapRequestException $e) {
            report($e);

            return ApiHelpers::codigo(502, 'SERVICIO_NO_DISPONIBLE', 'El servicio no está disponible. Intente más tarde.');
        }

        $dni = trim((string) ($xml->DNI ?? ''));
        if (!preg_match('/^\d{13}$/', $dni)) {
            // Motivo que dio el web service (ErrData), para soporte; la app solo recibe el código.
            Log::warning('token: qry_RecuperaDNIxQR sin DNI', [
                'motivo' => mb_substr(trim(($xml->ErrData->TipoDeError ?? '') . ' ' . ($xml->ErrData->DescripcionError ?? '')), 0, 200) ?: 'sin ErrData',
                'tipo' => $request->input('tipo'),
                'ip' => $request->ip(),
            ]);

            return ApiHelpers::codigo(404, 'IDENTIDAD_NO_ENCONTRADA', 'Cédula no encontrada.');
        }

        $sub = $request->attributes->get('dispositivo')?->sub;
        $ttl = (int) config('movil.token_consulta.ttl');
        $expira = time() + $ttl;
        $tokens = [];
        foreach (array_unique($request->input('propositos')) as $proposito) {
            $token = SesionDispositivo::base64url(random_bytes(32));
            Cache::put("consulta:$token", ['dni' => $dni, 'proposito' => $proposito, 'sub' => $sub, 'usos' => 0, 'expira' => $expira], $ttl);
            $tokens[$proposito] = $token;
        }

        Log::info('token_consulta_emitido', [
            'sub' => $sub,
            'sujeto' => substr(hash('sha256', $dni), 0, 16),
            'propositos' => array_keys($tokens),
            'ip' => $request->ip(),
        ]);
        $request->attributes->set('dni', $dni); // sujeto_hash en apilogs

        return response()->json(['tokens' => $tokens, 'expiraEn' => $ttl]);
    }
}
