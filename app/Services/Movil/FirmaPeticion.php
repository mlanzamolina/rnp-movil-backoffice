<?php

namespace App\Services\Movil;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Medida 2C: firma por petición.
 *
 * El token de sesión solo prueba que alguien lo tiene. Para que copiarlo a otra herramienta no
 * sirva, la sesión queda atada a una llave P-256 que vive en el hardware del teléfono y no se
 * puede exportar (Android Keystore; en iOS, la llave de App Attest), y cada petición trae:
 *
 *   X-Firma-Tiempo  segundos Unix, con el reloj corregido por `horaServidor` de la sesión
 *   X-Firma         base64 de la firma del texto canónico (canonica())
 *
 * Android firma con ECDSA-SHA256 (DER). iOS manda una assertion de App Attest sobre el mismo texto.
 * No se guarda estado por petición: la hora acota la reutilización de una petición capturada.
 */
class FirmaPeticion
{
    public const ENCABEZADO_FIRMA = 'X-Firma';
    public const ENCABEZADO_TIEMPO = 'X-Firma-Tiempo';

    private const VERSION = 'RNP1';

    public function __construct(private readonly AppAttest $apple)
    {
    }

    /** Llave pública P-256 en SubjectPublicKeyInfo DER (base64) -> PEM; null si no lo es. */
    public static function pemDeLlavePublica(string $spkiB64): ?string
    {
        $der = base64_decode($spkiB64, true);
        if ($der === false || strlen($der) < 80 || strlen($der) > 200) {
            return null;
        }

        $llave = @openssl_pkey_get_public(
            "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n"
        );
        $detalle = $llave ? openssl_pkey_get_details($llave) : false;
        if (!$detalle || ($detalle['type'] ?? null) !== OPENSSL_KEYTYPE_EC || ($detalle['ec']['curve_name'] ?? null) !== 'prime256v1') {
            return null;
        }

        return $detalle['key'];
    }

    /**
     * Texto que firma la app, una línea por dato:
     * versión, método, ruta decodificada, consulta ordenada, hora y SHA-256 del cuerpo.
     * La app arma exactamente lo mismo en services/security/requestSigning.js.
     */
    public static function canonica(Request $request, string $tiempo): string
    {
        return implode("\n", [
            self::VERSION,
            strtoupper($request->method()),
            '/' . ltrim(rawurldecode($request->getPathInfo()), '/'),
            self::consultaCanonica((string) $request->server->get('QUERY_STRING')),
            $tiempo,
            self::huellaCuerpo($request),
        ]);
    }

    /**
     * @param string $plataforma android | ios (claim `plat` de la sesión)
     * @param string $llavePem   llave pública con la que quedó atada la sesión
     *
     * @throws SesionException FIRMA_REQUERIDA | FIRMA_INVALIDA
     */
    public function verificar(Request $request, string $plataforma, string $llavePem): void
    {
        $firma = (string) $request->header(self::ENCABEZADO_FIRMA);
        $tiempo = (string) $request->header(self::ENCABEZADO_TIEMPO);
        if ($firma === '' || $tiempo === '') {
            throw new SesionException('FIRMA_REQUERIDA', 'La petición debe venir firmada por la aplicación.', 401);
        }

        $ventana = (int) config('movil.firma.ventana_segundos', 120);
        $this->exigir($request, ctype_digit($tiempo) && strlen($tiempo) <= 12 && abs(time() - (int) $tiempo) <= $ventana, 'tiempo');

        $bin = strlen($firma) <= 2048 ? base64_decode($firma, true) : false;
        $this->exigir($request, is_string($bin) && $bin !== '', 'base64');

        $mensaje = self::canonica($request, $tiempo);
        $valida = $plataforma === 'ios'
            ? $this->apple->assertionValida($llavePem, $bin, $mensaje)
            : openssl_verify($mensaje, $bin, $llavePem, OPENSSL_ALGO_SHA256) === 1;
        $this->exigir($request, $valida, 'firma');
    }

    /** Pares decodificados, vueltos a codificar (RFC 3986) y ordenados: no depende de cómo codificó el cliente. */
    private static function consultaCanonica(string $cruda): string
    {
        $pares = [];
        foreach (explode('&', $cruda) as $par) {
            if ($par === '') {
                continue;
            }
            [$clave, $valor] = array_pad(explode('=', $par, 2), 2, '');
            $pares[] = rawurlencode(urldecode($clave)) . '=' . rawurlencode(urldecode($valor));
        }
        sort($pares, SORT_STRING);

        return implode('&', $pares);
    }

    /** SHA-256 (hex) del cuerpo tal como llegó; "-" sin cuerpo o en multipart (archivos). */
    private static function huellaCuerpo(Request $request): string
    {
        if (str_starts_with(strtolower((string) $request->headers->get('Content-Type')), 'multipart/')) {
            return '-';
        }
        $cuerpo = (string) $request->getContent();

        return $cuerpo === '' ? '-' : hash('sha256', $cuerpo);
    }

    private function exigir(Request $request, bool $ok, string $motivo): void
    {
        if (!$ok) {
            Log::warning('firma_rechazada', ['motivo' => $motivo, 'ruta' => $request->path(), 'ip' => $request->ip()]);
            throw new SesionException('FIRMA_INVALIDA', 'La firma de la petición no es válida.', 401);
        }
    }
}
