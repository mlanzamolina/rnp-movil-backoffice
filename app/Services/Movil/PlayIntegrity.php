<?php

namespace App\Services\Movil;

use Google\Client;
use Google\Service\Exception as GoogleServiceException;
use Google\Service\PlayIntegrity as PlayIntegrityService;
use Google\Service\PlayIntegrity\DecodeIntegrityTokenRequest;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Medida 2A (Android): decodifica el veredicto con la API de Play Integrity. */
class PlayIntegrity
{
    /**
     * @param string|null $llavePublica llave del teléfono (SPKI en base64) tal como la mandó la app. Va dentro
     *                                  del requestHash: el veredicto de Google queda atado a esa llave.
     */
    public function verificar(string $integrityToken, string $desafio, ?string $llavePublica = null): void
    {
        $cfg = config('movil.play_integrity');

        UsoPlayIntegrity::registrarVerificacion();
        try {
            $client = new Client();
            $client->setAuthConfig($cfg['cuenta_servicio']);
            $client->addScope('https://www.googleapis.com/auth/playintegrity');
            $respuesta = (new PlayIntegrityService($client))->v1->decodeIntegrityToken(
                $cfg['package'],
                new DecodeIntegrityTokenRequest(['integrityToken' => $integrityToken]),
            );
        } catch (GoogleServiceException $e) {
            $http = (int) $e->getCode();
            $estado = json_decode($e->getMessage(), true)['error']['status'] ?? ($e->getErrors()[0]['reason'] ?? null);

            if ($http === 429 || in_array($estado, self::ESTADOS_DE_CUOTA, true)) {
                UsoPlayIntegrity::registrarCuotaAgotada();
                Log::error('play_integrity_cuota', ['http' => $http, 'estado' => $estado] + UsoPlayIntegrity::hoy());
                $this->noDisponible();
            }
            // 400: Google no pudo leer el token que mandó el cliente; es un rechazo, no una falla nuestra.
            if ($http === 400) {
                Log::warning('play_integrity_error', ['http' => $http, 'estado' => $estado]);
                $this->exigir(false, 'decode');
            }
            // 401/403 (cuenta de servicio sin acceso, API deshabilitada, proyecto no vinculado) o 5xx de Google.
            Log::error('play_integrity_no_disponible', ['http' => $http, 'estado' => $estado, 'error' => mb_substr($e->getMessage(), 0, 300)]);
            $this->noDisponible();
        } catch (Throwable $e) {
            // Sin salida a Google, JSON de la cuenta de servicio ilegible, etc.
            Log::error('play_integrity_no_disponible', ['error' => mb_substr($e->getMessage(), 0, 300)]);
            $this->noDisponible();
        }

        $veredicto = $respuesta->getTokenPayloadExternal();
        $detalle = $veredicto->getRequestDetails();

        // La app manda requestHash = SHA-256(desafío), o SHA-256(desafío.llavePublica) si firma sus
        // peticiones (Medida 2C); se acepta hex o base64url.
        $hash = hash('sha256', $llavePublica === null ? $desafio : $desafio . '.' . $llavePublica, true);
        $this->exigir(in_array($detalle?->getRequestHash(), [bin2hex($hash), SesionDispositivo::base64url($hash)], true), 'requestHash');
        $this->exigir($detalle?->getRequestPackageName() === $cfg['package'], 'package');
        $this->exigir(abs(time() * 1000 - (int) $detalle?->getTimestampMillis()) <= $cfg['ventana_segundos'] * 1000, 'timestamp');
        $this->exigir($veredicto->getAppIntegrity()?->getAppRecognitionVerdict() === 'PLAY_RECOGNIZED', 'appRecognition');
        $this->exigir(in_array('MEETS_DEVICE_INTEGRITY', $veredicto->getDeviceIntegrity()?->getDeviceRecognitionVerdict() ?? [], true), 'deviceIntegrity');
        if ($cfg['exigir_licencia']) {
            $this->exigir($veredicto->getAccountDetails()?->getAppLicensingVerdict() === 'LICENSED', 'licencia');
        }
    }

    private const ESTADOS_DE_CUOTA = ['RESOURCE_EXHAUSTED', 'rateLimitExceeded', 'quotaExceeded', 'dailyLimitExceeded', 'userRateLimitExceeded'];

    /**
     * Google no pudo verificar (cuota agotada, servicio caído, configuración): no es culpa del
     * teléfono, así que no se responde ATESTACION_FALLIDA sino un 503 que la app reintenta.
     */
    private function noDisponible(): never
    {
        throw new SesionException('VERIFICACION_NO_DISPONIBLE', 'La verificación de la app no está disponible en este momento. Intente de nuevo más tarde.', 503);
    }

    private function exigir(bool $ok, string $motivo): void
    {
        if (!$ok) {
            Log::warning('play_integrity_rechazado', ['motivo' => $motivo]);
            throw new SesionException('ATESTACION_FALLIDA', 'Esta copia de la app no está verificada. Instálela desde la tienda oficial.', 403);
        }
    }
}
