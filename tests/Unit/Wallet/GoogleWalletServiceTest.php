<?php

namespace Tests\Unit\Wallet;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Exceptions\WalletPassException;
use App\Services\Wallet\GoogleWalletService;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Tests\TestCase;

/**
 * Generador Google Wallet (FASE 7): enlace Save-to-Wallet con JWT
 * RS256 verificable, claims y GenericObject según PDF §10, y manejo
 * de configuración inválida sin fugas técnicas.
 *
 * Usa una cuenta de servicio SIMULADA (llave RSA generada en el test);
 * la mecánica de firma es idéntica a la real.
 */
class GoogleWalletServiceTest extends TestCase
{
    private const SAVE_PREFIX = 'https://pay.google.com/gp/v/save/';

    private static string $publicKeyPem;
    private static string $serviceAccountPath;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $privatePem);
        self::$publicKeyPem = openssl_pkey_get_details($key)['key'];

        self::$serviceAccountPath = tempnam(sys_get_temp_dir(), 'wallet_sa_') . '.json';
        file_put_contents(self::$serviceAccountPath, json_encode([
            'type' => 'service_account',
            'client_email' => 'wallet-test@rnp-test.iam.gserviceaccount.com',
            'private_key' => $privatePem,
        ]));
    }

    public static function tearDownAfterClass(): void
    {
        @unlink(self::$serviceAccountPath);

        parent::tearDownAfterClass();
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function service(array $overrides = []): GoogleWalletService
    {
        return new GoogleWalletService(array_merge([
            'enabled' => true,
            'issuer_id' => '3388000000023157384',
            'class_id' => '3388000000023157384.certificacion_nacimiento',
            'service_account_json' => self::$serviceAccountPath,
            'origins' => ['https://apptest.rnp.hn', 'https://app.rnp.hn'],
            'logo_url' => 'https://app.rnp.hn/images/RNPLOGO.png',
            'card_title' => 'Certificación de Nacimiento',
            'background_color' => '#0B4278',
        ], $overrides));
    }

    private function dto(): BirthCertificateData
    {
        return new BirthCertificateData(
            dni: '0801199012345',
            guid: 'GUID-001',
            fullName: 'MARÍA JOSÉ PÉREZ LÓPEZ',
            birthDate: '15-05-1990',
            issuedAt: '13-07-2026',
            verificationUrl: 'https://app.rnp.hn/valida/GUID-001',
        );
    }

    /**
     * @return array<string, mixed> Claims del JWT ya verificado.
     */
    private function decodeUrl(string $url): array
    {
        $this->assertStringStartsWith(self::SAVE_PREFIX, $url);

        $jwt = substr($url, strlen(self::SAVE_PREFIX));
        $decoded = JWT::decode($jwt, new Key(self::$publicKeyPem, 'RS256'));

        return json_decode((string) json_encode($decoded), true);
    }

    public function test_el_jwt_del_enlace_es_verificable_y_trae_los_claims_del_spec(): void
    {
        $claims = $this->decodeUrl($this->service()->generateBirthCertificateSaveUrl($this->dto()));

        $this->assertSame('wallet-test@rnp-test.iam.gserviceaccount.com', $claims['iss']);
        $this->assertSame('google', $claims['aud']);
        $this->assertSame('savetowallet', $claims['typ']);
        $this->assertSame(['https://apptest.rnp.hn', 'https://app.rnp.hn'], $claims['origins']);
        $this->assertEqualsWithDelta(time(), $claims['iat'], 10);
    }

    public function test_el_generic_object_describe_la_certificacion(): void
    {
        $claims = $this->decodeUrl($this->service()->generateBirthCertificateSaveUrl($this->dto()));
        $object = $claims['payload']['genericObjects'][0];

        $this->assertSame('3388000000023157384.birth_GUID-001', $object['id']);
        $this->assertSame('3388000000023157384.certificacion_nacimiento', $object['classId']);
        $this->assertSame('ACTIVE', $object['state']);
        $this->assertSame('MARÍA JOSÉ PÉREZ LÓPEZ', $object['header']['defaultValue']['value']);
        $this->assertSame('Certificación de Nacimiento', $object['cardTitle']['defaultValue']['value']);
        $this->assertSame('QR_CODE', $object['barcode']['type']);
        $this->assertSame('https://app.rnp.hn/valida/GUID-001', $object['barcode']['value']);

        $modules = array_column($object['textModulesData'], 'body', 'id');
        $this->assertSame('0801199012345', $modules['dni']);
        $this->assertSame('13-07-2026', $modules['fecha_emision']);
        $this->assertSame('15-05-1990', $modules['fecha_nacimiento']);
    }

    public function test_deshabilitado_reporta_is_enabled_false(): void
    {
        $this->assertFalse($this->service(['enabled' => false])->isEnabled());
    }

    public function test_service_account_inexistente_lanza_excepcion_generica(): void
    {
        $service = $this->service(['service_account_json' => '/no/existe.json']);

        try {
            $service->generateBirthCertificateSaveUrl($this->dto());
            $this->fail('Debió lanzar WalletPassException.');
        } catch (WalletPassException $e) {
            $this->assertSame('google', $e->stage());
            $this->assertSame(500, $e->httpStatus());
        }
    }

    public function test_service_account_sin_private_key_lanza_excepcion(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wallet_bad_sa_');
        file_put_contents($path, json_encode(['client_email' => 'x@y.com']));

        try {
            $this->service(['service_account_json' => $path])
                ->generateBirthCertificateSaveUrl($this->dto());
            $this->fail('Debió lanzar WalletPassException.');
        } catch (WalletPassException $e) {
            $this->assertSame(500, $e->httpStatus());
        } finally {
            @unlink($path);
        }
    }
}
