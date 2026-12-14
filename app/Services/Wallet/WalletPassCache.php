<?php

namespace App\Services\Wallet;

use Illuminate\Contracts\Cache\Repository as CacheRepository;

/**
 * Cache de pases Wallet generados (PDF §12).
 *
 * La generación implica SOAP + firmas criptográficas; se cachea el
 * resultado final por DNI para responder en milisegundos las consultas
 * repetidas. La clave usa HMAC-SHA256 del DNI con APP_KEY: nunca se
 * almacena ni se registra el DNI en claro en el backend de cache.
 */
class WalletPassCache
{
    private const KEY_PREFIX = 'wallet:birth:';

    public function __construct(
        private readonly CacheRepository $cache,
        private readonly bool $enabled,
        private readonly int $ttlDays,
        private readonly string $secret,
    ) {
    }

    /**
     * Pases previamente generados para el DNI, o null si no hay
     * entrada vigente (o el cache está deshabilitado).
     *
     * @return array{apple: ?string, google: ?string}|null
     */
    public function get(string $dni): ?array
    {
        if (!$this->enabled) {
            return null;
        }

        $value = $this->cache->get($this->key($dni));

        return is_array($value) ? $value : null;
    }

    /**
     * Guarda el resultado de una generación exitosa.
     *
     * @param array{apple: ?string, google: ?string} $passes
     */
    public function put(string $dni, array $passes): void
    {
        if (!$this->enabled) {
            return;
        }

        $this->cache->put($this->key($dni), $passes, now()->addDays(max(1, $this->ttlDays)));
    }

    private function key(string $dni): string
    {
        return self::KEY_PREFIX . hash_hmac('sha256', $dni, $this->secret);
    }
}
