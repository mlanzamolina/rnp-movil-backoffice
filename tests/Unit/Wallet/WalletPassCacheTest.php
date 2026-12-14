<?php

namespace Tests\Unit\Wallet;

use App\Services\Wallet\WalletPassCache;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Cache de pases (FASE 8): clave hasheada sin DNI plano, respeto de
 * enabled y expiración por TTL.
 */
class WalletPassCacheTest extends TestCase
{
    private const DNI = '0801199012345';
    private const SECRET = 'clave-de-prueba';

    private Repository $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = new Repository(new ArrayStore());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function cache(bool $enabled = true, int $ttlDays = 30): WalletPassCache
    {
        return new WalletPassCache($this->store, $enabled, $ttlDays, self::SECRET);
    }

    public function test_miss_devuelve_null(): void
    {
        $this->assertNull($this->cache()->get(self::DNI));
    }

    public function test_put_y_get_devuelven_el_mismo_resultado(): void
    {
        $passes = ['apple' => 'BASE64', 'google' => 'https://pay.google.com/gp/v/save/jwt'];

        $cache = $this->cache();
        $cache->put(self::DNI, $passes);

        $this->assertSame($passes, $cache->get(self::DNI));
    }

    public function test_la_clave_del_backend_no_contiene_el_dni_plano(): void
    {
        $this->cache()->put(self::DNI, ['apple' => null, 'google' => 'x']);

        $expectedKey = 'wallet:birth:' . hash_hmac('sha256', self::DNI, self::SECRET);

        $this->assertTrue($this->store->has($expectedKey));
        $this->assertStringNotContainsString(self::DNI, $expectedKey);
    }

    public function test_deshabilitado_no_guarda_ni_devuelve(): void
    {
        $cache = $this->cache(enabled: false);
        $cache->put(self::DNI, ['apple' => 'x', 'google' => 'y']);

        $this->assertNull($cache->get(self::DNI));
    }

    public function test_la_entrada_expira_despues_del_ttl(): void
    {
        $cache = $this->cache(ttlDays: 30);
        $cache->put(self::DNI, ['apple' => 'x', 'google' => 'y']);

        Carbon::setTestNow(Carbon::now()->addDays(31));

        $this->assertNull($cache->get(self::DNI));
    }

    public function test_dnis_distintos_usan_claves_independientes(): void
    {
        $cache = $this->cache();
        $cache->put(self::DNI, ['apple' => 'a', 'google' => 'b']);

        $this->assertNull($cache->get('0801199054321'));
    }
}
