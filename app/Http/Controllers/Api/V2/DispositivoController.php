<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Movil\AppAttest;
use App\Services\Movil\BypassPruebas;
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
        $bypass = class_exists(BypassPruebas::class) && BypassPruebas::autoriza($request);
        try {
            if (!$bypass) {
                $this->atestar($request, $play, $apple);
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

        $sesion = $this->sesiones->emitir($request->input('instalacionId'), $request->input('plataforma'), $request->input('appVersion'));
        Log::info('sesion_emitida', [
            'instalacionId' => $request->input('instalacionId'),
            'plataforma' => $request->input('plataforma'),
            'version' => $request->input('appVersion'),
            'jti' => $sesion['jti'],
            'ip' => $request->ip(),
            'bypass' => $bypass,
        ]);

        return response()->json(['tokenSesion' => $sesion['tokenSesion'], 'expiraEn' => $sesion['expiraEn']]);
    }

    /** @throws SesionException */
    private function atestar(Request $request, PlayIntegrity $play, AppAttest $apple): void
    {
        $a = (array) $request->input('atestacion', []);
        $desafio = $request->input('desafio');

        if ($request->input('plataforma') === 'android') {
            if (empty($a['integrityToken'])) {
                throw new SesionException('ATESTACION_FALLIDA', 'Falta integrityToken.', 403);
            }
            $play->verificar((string) $a['integrityToken'], $desafio);

            return;
        }

        if (empty($a['keyId'])) {
            throw new SesionException('ATESTACION_FALLIDA', 'Falta keyId.', 403);
        }
        if (!empty($a['attestation'])) {
            $apple->registrar((string) $a['keyId'], (string) $a['attestation'], $desafio, $request->input('instalacionId'));
        } elseif (!empty($a['assertion'])) {
            $apple->verificarAssertion((string) $a['keyId'], (string) $a['assertion'], $desafio);
        } else {
            throw new SesionException('ATESTACION_FALLIDA', 'Falta attestation o assertion.', 403);
        }
    }
}
