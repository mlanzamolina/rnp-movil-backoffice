<?php

namespace App\Services\Movil;

use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Medida 2A: desafío de un solo uso y JWT ES256 de sesión de dispositivo.
 * El jti vive en caché con el mismo TTL; borrarlo revoca la sesión.
 */
class SesionDispositivo
{
    public function crearDesafio(): array
    {
        $ttl = (int) config('movil.sesion.desafio_ttl');
        $desafio = self::base64url(random_bytes(32));
        Cache::put("desafio:$desafio", true, $ttl);

        return ['desafio' => $desafio, 'expiraEn' => $ttl];
    }

    /** Un solo uso: existe -> se borra y devuelve true. */
    public function consumirDesafio(string $desafio): bool
    {
        return (bool) Cache::pull("desafio:$desafio");
    }

    /** @param string|null $llavePem llave pública del teléfono; con ella cada petición debe venir firmada (Medida 2C). */
    public function emitir(string $instalacionId, string $plataforma, string $version, ?string $llavePem = null): array
    {
        $ahora = time();
        $duracion = (int) config('movil.sesion.duracion');
        $jti = (string) Str::uuid();

        $token = JWT::encode(($llavePem === null ? [] : ['fir' => 1]) + [
            'iss' => config('movil.jwt.iss'),
            'aud' => config('movil.jwt.aud'),
            'sub' => $instalacionId,
            'plat' => $plataforma,
            'ver' => $version,
            'iat' => $ahora,
            'exp' => $ahora + $duracion,
            'jti' => $jti,
        ], $this->leer(config('movil.jwt.privada')), 'ES256', config('movil.jwt.kid'));

        Cache::put("jti:$jti", $llavePem === null ? $instalacionId : ['sub' => $instalacionId, 'llave' => $llavePem], $duracion);

        // jti: solo para el log del servidor; no se devuelve a la app.
        return ['tokenSesion' => $token, 'expiraEn' => $duracion, 'jti' => $jti];
    }

    /** @throws SesionException */
    public function verificar(?string $token): object
    {
        if (!$token) {
            throw new SesionException('SESION_REQUERIDA', 'Se requiere sesión de dispositivo.', 401);
        }

        JWT::$leeway = 5;
        try {
            $payload = JWT::decode($token, $this->llavesPublicas());
        } catch (ExpiredException) {
            throw new SesionException('SESION_EXPIRADA', 'La sesión venció. Intente de nuevo.', 401);
        } catch (Throwable) {
            throw new SesionException('SESION_INVALIDA', 'Sesión inválida.', 401);
        }

        $guardado = Cache::get('jti:' . ($payload->jti ?? ''));
        if (($payload->iss ?? null) !== config('movil.jwt.iss')
            || ($payload->aud ?? null) !== config('movil.jwt.aud')
            || $guardado === null) {
            throw new SesionException('SESION_INVALIDA', 'Sesión inválida.', 401);
        }

        // Llave del teléfono con la que quedó atada la sesión. No es un claim: sale del servidor.
        $payload->llave = is_array($guardado) ? ($guardado['llave'] ?? null) : null;
        if (!empty($payload->fir) && !$payload->llave) {
            throw new SesionException('SESION_INVALIDA', 'Sesión inválida.', 401);
        }

        return $payload;
    }

    public function revocar(string $jti): void
    {
        Cache::forget("jti:$jti");
    }

    /** kid actual y, durante una rotación, el anterior. */
    private function llavesPublicas(): array
    {
        $llaves = [config('movil.jwt.kid') => new Key($this->leer(config('movil.jwt.publica')), 'ES256')];
        if (config('movil.jwt.kid_anterior') && config('movil.jwt.publica_anterior')) {
            $llaves[config('movil.jwt.kid_anterior')] = new Key($this->leer(config('movil.jwt.publica_anterior')), 'ES256');
        }

        return $llaves;
    }

    private function leer(string $ruta): string
    {
        $pem = @file_get_contents($ruta);
        if ($pem === false) {
            throw new RuntimeException("No se pudo leer la llave JWT: $ruta");
        }

        return $pem;
    }

    public static function base64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }
}
