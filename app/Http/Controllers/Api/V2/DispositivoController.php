<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Movil\AjustesMovil;
use App\Services\Movil\AppAttest;
use App\Services\Movil\BypassPruebas;
use App\Services\Movil\FirmaPeticion;
use App\Services\Movil\PlayIntegrity;
use App\Services\Movil\SesionDispositivo;
use App\Services\Movil\SesionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/** Medida 2A: GET /api/v2/dispositivo/desafio y POST /api/v2/dispositivo/sesion. */
class DispositivoController extends Controller
{
    public function __construct(private readonly SesionDispositivo $sesiones)
    {
    }

    public function desafio(): JsonResponse
    {
        return response()->json($this->sesiones->crearDesafio());
    }

    public function sesion(Request $request, PlayIntegrity $play, AppAttest $apple): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'plataforma' => 'required|in:android,ios',
            'desafio' => 'required|string|max:64',
            'appVersion' => 'required|string|max:20',
            'instalacionId' => 'required|string|max:64|regex:/^[A-Za-z0-9\-]+$/',
            'atestacion' => 'nullable|array',
            'atestacion.llavePublica' => 'nullable|string|max:400',
        ]);
        if ($v->fails()) {
            return ApiHelpers::codigo(400, 'SOLICITUD_INVALIDA', $v->errors()->first());
        }

        if (!$this->sesiones->consumirDesafio($request->input('desafio'))) {
            return ApiHelpers::codigo(400, 'DESAFIO_INVALIDO', 'El desafío no existe, expiró o ya fue usado.');
        }
        if (version_compare($request->input('appVersion'), (string) config('movil.version_minima'), '<')) {
            return ApiHelpers::codigo(426, 'ACTUALIZAR_APP', 'Debe actualizar la aplicación.');
        }

        // Solo apptest: el archivo BypassPruebas.php no existe en producción.
        $bypass = AjustesMovil::bypassDisponible() && BypassPruebas::autoriza($request);
        try {
            // Llave pública del teléfono con la que queda atada la sesión (Medida 2C); null sin ella.
            $llave = $bypass ? null : $this->atestar($request, $play, $apple);
            if ($llave === null && !$bypass && config('movil.firma.exigir')) {
                // Build anterior a la firma por petición: no puede probar el origen de cada consulta.
                throw new SesionException('ACTUALIZAR_APP', 'Debe actualizar la aplicación.', 426);
            }
        } catch (SesionException $e) {
            Log::warning('atestacion_fallida', [
                'codigo' => $e->codigo,
                'instalacionId' => $request->input('instalacionId'),
                'plataforma' => $request->input('plataforma'),
                'ip' => $request->ip(),
            ]);

            return ApiHelpers::codigo($e->http, $e->codigo, $e->getMessage());
        }

        $sesion = $this->sesiones->emitir($request->input('instalacionId'), $request->input('plataforma'), $request->input('appVersion'), $llave);
        Log::info('sesion_emitida', [
            'instalacionId' => $request->input('instalacionId'),
            'plataforma' => $request->input('plataforma'),
            'version' => $request->input('appVersion'),
            'jti' => $sesion['jti'],
            'ip' => $request->ip(),
            'bypass' => $bypass,
            'firma' => $llave !== null,
        ]);

        return response()->json([
            'tokenSesion' => $sesion['tokenSesion'],
            'expiraEn' => $sesion['expiraEn'],
            // firma: la app debe firmar cada petición de esta sesión. horaServidor: para X-Firma-Tiempo,
            // sin depender de que el reloj del teléfono esté bien.
            'firma' => $llave !== null,
            'horaServidor' => time(),
        ]);
    }

    /**
     * @return string|null llave pública (PEM) del teléfono, si la app la presentó
     * @throws SesionException
     */
    private function atestar(Request $request, PlayIntegrity $play, AppAttest $apple): ?string
    {
        $a = (array) $request->input('atestacion', []);
        $desafio = $request->input('desafio');

        if ($request->input('plataforma') === 'android') {
            if (empty($a['integrityToken'])) {
                throw new SesionException('ATESTACION_FALLIDA', 'Falta integrityToken.', 403);
            }
            // Android: la llave vive en el Keystore; va dentro del requestHash que firma Google.
            $llavePublica = isset($a['llavePublica']) ? (string) $a['llavePublica'] : null;
            $pem = $llavePublica === null ? null : FirmaPeticion::pemDeLlavePublica($llavePublica);
            if ($llavePublica !== null && $pem === null) {
                Log::warning('play_integrity_rechazado', ['motivo' => 'llavePublica']);
                throw new SesionException('ATESTACION_FALLIDA', 'Esta copia de la app no está verificada. Instálela desde la tienda oficial.', 403);
            }
            $play->verificar((string) $a['integrityToken'], $desafio, $llavePublica);

            return $pem;
        }

        if (empty($a['keyId'])) {
            throw new SesionException('ATESTACION_FALLIDA', 'Falta keyId.', 403);
        }
        // iOS: la llave es la de App Attest (Secure Enclave), ya validada con Apple.
        if (!empty($a['attestation'])) {
            return $apple->registrar((string) $a['keyId'], (string) $a['attestation'], $desafio, $request->input('instalacionId'));
        }
        if (!empty($a['assertion'])) {
            return $apple->verificarAssertion((string) $a['keyId'], (string) $a['assertion'], $desafio);
        }

        throw new SesionException('ATESTACION_FALLIDA', 'Falta attestation o assertion.', 403);
    }
}
