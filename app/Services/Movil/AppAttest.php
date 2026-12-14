<?php

namespace App\Services\Movil;

use App\Models\AppAttestLlave;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Medida 2A (iOS): validación local de App Attest.
 * https://developer.apple.com/documentation/devicecheck/validating-apps-that-connect-to-your-server
 */
class AppAttest
{
    private const OID_NONCE = '1.2.840.113635.100.8.2';

    /**
     * Primera vez por instalación: valida el attestation y guarda la llave pública.
     * @return string llave pública (PEM), con la que queda atada la sesión
     */
    public function registrar(string $keyId, string $attestationB64, string $desafio, ?string $instalacionId): string
    {
        $cfg = config('movil.app_attest');
        $att = $this->cbor($attestationB64);
        $this->exigir(
            ($att['fmt'] ?? null) === 'apple-appattest'
            && isset($att['attStmt']['x5c'][0], $att['attStmt']['x5c'][1])
            && is_string($att['authData'] ?? null) && strlen($att['authData']) >= 87,
            'formato'
        );

        $hoja = $this->pem($att['attStmt']['x5c'][0]);
        $intermedio = $this->pem($att['attStmt']['x5c'][1]);
        $raiz = @file_get_contents((string) $cfg['root_ca']);
        $this->exigir($raiz !== false, 'root_ca');

        // 1. Cadena hasta Apple App Attestation Root CA y vigencia.
        $this->exigir(
            openssl_x509_verify($hoja, openssl_pkey_get_public($intermedio)) === 1
            && openssl_x509_verify($intermedio, openssl_pkey_get_public($raiz)) === 1,
            'cadena'
        );
        foreach ([$hoja, $intermedio] as $cert) {
            $info = openssl_x509_parse($cert);
            $this->exigir($info && $info['validFrom_time_t'] <= time() && $info['validTo_time_t'] >= time(), 'vigencia');
        }

        // 2-3. nonce = SHA256(authData || SHA256(desafío)), incrustado en la extensión del certificado hoja.
        $authData = $att['authData'];
        $nonce = hash('sha256', $authData . hash('sha256', $desafio, true), true);
        $ext = (string) (openssl_x509_parse($hoja)['extensions'][self::OID_NONCE] ?? '');
        $this->exigir(strlen($ext) >= 32 && hash_equals($nonce, substr($ext, -32)), 'nonce');

        // 4. keyId = SHA256(llave pública sin comprimir).
        $detalle = openssl_pkey_get_details(openssl_pkey_get_public($hoja));
        $this->exigir(($detalle['type'] ?? null) === OPENSSL_KEYTYPE_EC, 'tipo_llave');
        $punto = "\x04" . str_pad($detalle['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($detalle['ec']['y'], 32, "\0", STR_PAD_LEFT);
        $keyIdBin = (string) base64_decode($keyId, true);
        $this->exigir(hash_equals(hash('sha256', $punto, true), $keyIdBin), 'keyId');

        // 5-8. authData: rpIdHash, contador 0, aaguid, credentialId.
        $this->exigir(hash_equals(hash('sha256', (string) $cfg['app_id'], true), substr($authData, 0, 32)), 'app_id');
        $this->exigir(unpack('N', substr($authData, 33, 4))[1] === 0, 'contador');
        $aaguid = substr($authData, 37, 16);
        $this->exigir(
            $aaguid === "appattest\0\0\0\0\0\0\0" || ($cfg['aceptar_development'] && $aaguid === 'appattestdevelop'),
            'aaguid'
        );
        $largo = unpack('n', substr($authData, 53, 2))[1];
        $this->exigir($largo === 32 && hash_equals(substr($authData, 55, 32), $keyIdBin), 'credentialId');

        AppAttestLlave::updateOrCreate(
            ['key_id' => $keyId],
            ['llave_publica' => $detalle['key'], 'contador' => 0, 'instalacion_id' => $instalacionId],
        );

        return $detalle['key'];
    }

    /**
     * Veces siguientes: firma de SHA256(authenticatorData || SHA256(desafío)) y contador creciente.
     * @return string llave pública (PEM), con la que queda atada la sesión
     */
    public function verificarAssertion(string $keyId, string $assertionB64, string $desafio): string
    {
        $llave = AppAttestLlave::find($keyId);
        $this->exigir($llave !== null, 'llave_desconocida');

        $as = $this->cbor($assertionB64);
        $this->exigir(
            is_string($as['signature'] ?? null) && is_string($as['authenticatorData'] ?? null) && strlen($as['authenticatorData']) >= 37,
            'formato'
        );

        $nonce = hash('sha256', $as['authenticatorData'] . hash('sha256', $desafio, true), true);
        $this->exigir(
            openssl_verify($nonce, $as['signature'], openssl_pkey_get_public($llave->llave_publica), OPENSSL_ALGO_SHA256) === 1,
            'firma'
        );
        $this->exigir(hash_equals(hash('sha256', (string) config('movil.app_attest.app_id'), true), substr($as['authenticatorData'], 0, 32)), 'app_id');

        $contador = unpack('N', substr($as['authenticatorData'], 33, 4))[1];
        $this->exigir($contador > $llave->contador, 'contador');
        $llave->update(['contador' => $contador]);

        return $llave->llave_publica;
    }

    /**
     * Firma por petición (Medida 2C): assertion sobre un texto cualquiera con la llave de la sesión.
     * No toca el contador: las peticiones van en paralelo y llegan desordenadas.
     */
    public function assertionValida(string $llavePem, string $assertionBin, string $mensaje): bool
    {
        try {
            $as = Cbor::decodificar($assertionBin);
        } catch (Throwable) {
            return false;
        }
        if (!is_array($as) || !is_string($as['signature'] ?? null) || !is_string($as['authenticatorData'] ?? null) || strlen($as['authenticatorData']) < 37) {
            return false;
        }

        $nonce = hash('sha256', $as['authenticatorData'] . hash('sha256', $mensaje, true), true);
        $llave = openssl_pkey_get_public($llavePem);

        return $llave !== false
            && openssl_verify($nonce, $as['signature'], $llave, OPENSSL_ALGO_SHA256) === 1
            && hash_equals(hash('sha256', (string) config('movil.app_attest.app_id'), true), substr($as['authenticatorData'], 0, 32));
    }

    private function cbor(string $b64): array
    {
        $bin = base64_decode($b64, true);
        $this->exigir($bin !== false, 'base64');
        try {
            $valor = Cbor::decodificar($bin);
        } catch (Throwable) {
            $valor = null;
        }
        $this->exigir(is_array($valor), 'cbor');

        return $valor;
    }

    private function pem(string $der): string
    {
        return "-----BEGIN CERTIFICATE-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END CERTIFICATE-----\n";
    }

    private function exigir(bool $ok, string $motivo): void
    {
        if (!$ok) {
            Log::warning('app_attest_rechazado', ['motivo' => $motivo]);
            throw new SesionException('ATESTACION_FALLIDA', 'Esta copia de la app no está verificada. Instálela desde la tienda oficial.', 403);
        }
    }
}
