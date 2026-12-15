<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Producción está detrás de un balanceador. La IP del cliente (límites por IP, apilogs) sale
 * de X-Forwarded-For solo cuando la petición viene de un proxy de TRUSTED_PROXIES.
 */
class IpDelClienteTest extends TestCase
{
    private const BALANCEADOR = '10.20.41.174';

    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/_prueba/ip', fn (Request $request) => [
            'ip' => $request->ip(), 'host' => $request->getHost(), 'https' => $request->isSecure(),
        ]);
    }

    private function ip(string $remota, array $encabezados): \Illuminate\Testing\TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $remota])->get('/_prueba/ip', $encabezados);
    }

    public function test_sin_proxy_de_confianza_se_ignora_x_forwarded_for(): void
    {
        config(['trustedproxy.proxies' => null]);

        $this->ip(self::BALANCEADOR, ['X-Forwarded-For' => '190.4.1.1'])->assertJsonPath('ip', self::BALANCEADOR);
    }

    public function test_desde_el_balanceador_se_toma_la_ip_del_cliente(): void
    {
        config(['trustedproxy.proxies' => [self::BALANCEADOR]]);

        $this->ip(self::BALANCEADOR, ['X-Forwarded-For' => '190.4.1.1'])->assertJsonPath('ip', '190.4.1.1');
        // Lo que el cliente haya puesto antes en la cadena no cuenta: vale lo que agregó el balanceador.
        $this->ip(self::BALANCEADOR, ['X-Forwarded-For' => '1.2.3.4, 190.4.1.1'])->assertJsonPath('ip', '190.4.1.1');
    }

    public function test_un_cliente_directo_no_puede_inventarse_la_ip(): void
    {
        config(['trustedproxy.proxies' => [self::BALANCEADOR]]);

        $this->ip('200.1.1.1', ['X-Forwarded-For' => '190.4.1.1'])->assertJsonPath('ip', '200.1.1.1');
    }

    public function test_solo_se_confia_en_la_ip_no_en_host_ni_esquema(): void
    {
        config(['trustedproxy.proxies' => [self::BALANCEADOR]]);

        $this->ip(self::BALANCEADOR, [
            'X-Forwarded-For' => '190.4.1.1', 'X-Forwarded-Host' => 'otro.ejemplo', 'X-Forwarded-Proto' => 'https',
        ])->assertJsonPath('ip', '190.4.1.1')->assertJsonPath('host', 'localhost')->assertJsonPath('https', false);
    }

    public function test_trusted_proxies_se_lee_del_env_como_lista(): void
    {
        $leer = fn () => (require config_path('trustedproxy.php'))['proxies'];

        putenv('TRUSTED_PROXIES=10.20.41.174, 10.20.41.0/24');
        $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = '10.20.41.174, 10.20.41.0/24';
        $this->assertSame(['10.20.41.174', '10.20.41.0/24'], $leer());

        putenv('TRUSTED_PROXIES');
        unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
        $this->assertNull($leer());
    }
}
