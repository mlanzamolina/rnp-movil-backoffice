<?php

namespace Tests\Unit\Wallet;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Repositories\BirthCertificateRepositoryInterface;
use App\Services\Wallet\Contracts\ApplePassGeneratorInterface;
use App\Services\Wallet\Contracts\GoogleWalletPassGeneratorInterface;
use App\Services\Wallet\WalletPassCache;
use App\Services\Wallet\WalletPassService;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Tests\TestCase;

/**
 * Orquestador (FASES 4 y 8): coordinación repositorio -> generadores,
 * plataformas deshabilitadas y comportamiento del cache (solo se
 * cachean éxitos; los hit no vuelven a tocar SOAP ni firmas).
 */
class WalletPassServiceTest extends TestCase
{
    private const DNI = '0801199012345';

    private object $repo;
    private object $apple;
    private object $google;

    protected function setUp(): void
    {
        parent::setUp();

        $certificate = new BirthCertificateData(
            dni: self::DNI,
            guid: 'GUID-001',
            fullName: 'MARÍA JOSÉ PÉREZ LÓPEZ',
            birthDate: '15-05-1990',
            issuedAt: '13-07-2026',
            verificationUrl: 'https://app.rnp.hn/valida/GUID-001',
        );

        $this->repo = new class($certificate) implements BirthCertificateRepositoryInterface {
            public int $calls = 0;

            public function __construct(public ?BirthCertificateData $result)
            {
            }

            public function findAvailableBirthCertificate(string $dni): ?BirthCertificateData
            {
                $this->calls++;

                return $this->result;
            }
        };

        $this->apple = new class implements ApplePassGeneratorInterface {
            public int $calls = 0;
            public bool $enabled = true;

            public function isEnabled(): bool
            {
                return $this->enabled;
            }

            public function generateBirthCertificatePass(BirthCertificateData $certificate): string
            {
                $this->calls++;

                return 'PKPASS_BASE64';
            }
        };

        $this->google = new class implements GoogleWalletPassGeneratorInterface {
            public int $calls = 0;
            public bool $enabled = true;

            public function isEnabled(): bool
            {
                return $this->enabled;
            }

            public function generateBirthCertificateSaveUrl(BirthCertificateData $certificate): string
            {
                $this->calls++;

                return 'https://pay.google.com/gp/v/save/jwt-firmado';
            }
        };
    }

    private function service(bool $cacheEnabled = true): WalletPassService
    {
        $cache = new WalletPassCache(
            new Repository(new ArrayStore()),
            $cacheEnabled,
            30,
            'clave-de-prueba',
        );

        return new WalletPassService($this->repo, $this->apple, $this->google, $cache);
    }

    public function test_genera_ambos_pases_cuando_hay_certificacion(): void
    {
        $result = $this->service()->birthCertificatePass(self::DNI);

        $this->assertSame([
            'apple' => 'PKPASS_BASE64',
            'google' => 'https://pay.google.com/gp/v/save/jwt-firmado',
        ], $result);
    }

    public function test_cache_hit_no_vuelve_a_invocar_repositorio_ni_generadores(): void
    {
        $service = $this->service();

        $first = $service->birthCertificatePass(self::DNI);
        $second = $service->birthCertificatePass(self::DNI);

        $this->assertSame($first, $second);
        $this->assertSame(1, $this->repo->calls);
        $this->assertSame(1, $this->apple->calls);
        $this->assertSame(1, $this->google->calls);
    }

    public function test_cache_deshabilitado_genera_en_cada_llamada(): void
    {
        $service = $this->service(cacheEnabled: false);

        $service->birthCertificatePass(self::DNI);
        $service->birthCertificatePass(self::DNI);

        $this->assertSame(2, $this->repo->calls);
    }

    public function test_sin_certificacion_devuelve_null_y_no_se_cachea(): void
    {
        $this->repo->result = null;
        $service = $this->service();

        $this->assertNull($service->birthCertificatePass(self::DNI));
        $this->assertNull($service->birthCertificatePass(self::DNI));

        // Reintenta la fuente oficial en cada llamada (p. ej. persona
        // recién inscrita): el 404 nunca queda cacheado.
        $this->assertSame(2, $this->repo->calls);
    }

    public function test_resultado_sin_ningun_pase_no_se_cachea(): void
    {
        $this->apple->enabled = false;
        $this->google->enabled = false;
        $service = $this->service();

        $service->birthCertificatePass(self::DNI);
        $service->birthCertificatePass(self::DNI);

        // Al habilitar una plataforma después, la siguiente llamada
        // debe generar el pase en lugar de servir el vacío cacheado.
        $this->google->enabled = true;
        $result = $service->birthCertificatePass(self::DNI);

        $this->assertSame(3, $this->repo->calls);
        $this->assertSame('https://pay.google.com/gp/v/save/jwt-firmado', $result['google']);
    }

    public function test_plataforma_deshabilitada_devuelve_null_sin_invocar_generador(): void
    {
        $this->apple->enabled = false;

        $result = $this->service()->birthCertificatePass(self::DNI);

        $this->assertNull($result['apple']);
        $this->assertSame(0, $this->apple->calls);
        $this->assertSame('https://pay.google.com/gp/v/save/jwt-firmado', $result['google']);
    }
}
