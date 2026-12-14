<?php

namespace App\Services\Movil;

use Google\Client;
use Google\Service\PlayIntegrity as PlayIntegrityService;
use Google\Service\PlayIntegrity\DecodeIntegrityTokenRequest;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Medida 2A (Android): decodifica el veredicto con la API de Play Integrity. */
class PlayIntegrity
{
    public function verificar(string $integrityToken, string $desafio): void
    {
        $cfg = config('movil.play_integrity');

        try {
            $client = new Client();
            $client->setAuthConfig($cfg['cuenta_servicio']);
            $client->addScope('https://www.googleapis.com/auth/playintegrity');
            $respuesta = (new PlayIntegrityService($client))->v1->decodeIntegrityToken(
                $cfg['package'],
                new DecodeIntegrityTokenRequest(['integrityToken' => $integrityToken]),
            );
        } catch (Throwable $e) {
            Log::warning('play_integrity_error', ['error' => $e->getMessage()]);
            $this->exigir(false, 'decode');
        }

        $veredicto = $respuesta->getTokenPayloadExternal();
        $detalle = $veredicto->getRequestDetails();

        // La app manda requestHash = SHA-256(desafío); se acepta hex o base64url.
        $hash = hash('sha256', $desafio, true);
        $this->exigir(in_array($detalle?->getRequestHash(), [bin2hex($hash), SesionDispositivo::base64url($hash)], true), 'requestHash');
        $this->exigir($detalle?->getRequestPackageName() === $cfg['package'], 'package');
        $this->exigir(abs(time() * 1000 - (int) $detalle?->getTimestampMillis()) <= $cfg['ventana_segundos'] * 1000, 'timestamp');
        $this->exigir($veredicto->getAppIntegrity()?->getAppRecognitionVerdict() === 'PLAY_RECOGNIZED', 'appRecognition');
        $this->exigir(in_array('MEETS_DEVICE_INTEGRITY', $veredicto->getDeviceIntegrity()?->getDeviceRecognitionVerdict() ?? [], true), 'deviceIntegrity');
        if ($cfg['exigir_licencia']) {
            $this->exigir($veredicto->getAccountDetails()?->getAppLicensingVerdict() === 'LICENSED', 'licencia');
        }
    }

    private function exigir(bool $ok, string $motivo): void
    {
        if (!$ok) {
            Log::warning('play_integrity_rechazado', ['motivo' => $motivo]);
            throw new SesionException('ATESTACION_FALLIDA', 'Esta copia de la app no está verificada. Instálela desde la tienda oficial.', 403);
        }
    }
}
