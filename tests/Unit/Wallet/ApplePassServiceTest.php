<?php

namespace Tests\Unit\Wallet;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Exceptions\WalletPassException;
use App\Services\Wallet\ApplePassService;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;
use ZipArchive;

/**
 * Generador Apple Wallet (FASE 6): estructura del .pkpass, manifest
 * SHA-1, firma PKCS#7 en DER y limpieza de temporales.
 *
 * Usa un certificado AUTOFIRMADO exportado a .p12 (misma mecánica de
 * firma que el certificado Pass Type ID real; la confianza de Apple
 * solo puede validarse con el .p12 emitido por Apple Developer).
 */
class ApplePassServiceTest extends TestCase
{
    private static string $workRoot;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        self::$workRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wallet_apple_test_' . uniqid();
        mkdir(self::$workRoot . '/assets', 0700, true);
        mkdir(self::$workRoot . '/tmp', 0700, true);
        mkdir(self::$workRoot . '/passes', 0700, true);

        // Certificado autofirmado + .p12 de prueba.
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => 'Pass Test RNP'], $key);
        $cert = openssl_csr_sign($csr, null, $key, 30, ['digest_alg' => 'sha256']);

        openssl_x509_export_to_file($cert, self::$workRoot . '/wwdr.pem');
        openssl_pkcs12_export_to_file($cert, self::$workRoot . '/pass.p12', $key, 'clave-prueba');

        // icon.png mínimo (29x29) requerido por el paquete.
        $img = imagecreatetruecolor(29, 29);
        imagepng($img, self::$workRoot . '/assets/icon.png');
        imagedestroy($img);
    }

    public static function tearDownAfterClass(): void
    {
        // Sin facades: en este punto la aplicación ya fue destruida.
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::$workRoot, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir(self::$workRoot);

        parent::tearDownAfterClass();
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function service(array $overrides = []): ApplePassService
    {
        return new ApplePassService(array_merge([
            'enabled' => true,
            'pass_type_id' => 'pass.hn.rnp.certificacion.nacimiento',
            'team_id' => 'TESTTEAM01',
            'organization' => 'Registro Nacional de las Personas',
            'description' => 'Certificación de Nacimiento',
            'logo_text' => 'RNP',
            'p12_path' => self::$workRoot . '/pass.p12',
            'p12_password' => 'clave-prueba',
            'cert_path' => null,
            'key_path' => null,
            'key_password' => null,
            'wwdr_path' => self::$workRoot . '/wwdr.pem',
            'assets_path' => self::$workRoot . '/assets',
            'return_mode' => 'base64',
            'public_base_url' => null,
            'background_color' => 'rgb(11,66,120)',
            'foreground_color' => 'rgb(255,255,255)',
            'label_color' => 'rgb(255,255,255)',
            'tmp_path' => self::$workRoot . '/tmp',
            'passes_path' => self::$workRoot . '/passes',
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

    public function test_genera_un_pkpass_firmado_con_estructura_valida(): void
    {
        $base64 = $this->service()->generateBirthCertificatePass($this->dto());

        $pkpassPath = self::$workRoot . '/resultado.pkpass';
        file_put_contents($pkpassPath, base64_decode($base64, true));

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($pkpassPath), 'El Base64 no contiene un ZIP válido.');

        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $files[] = $zip->getNameIndex($i);
        }

        foreach (['pass.json', 'manifest.json', 'signature', 'icon.png'] as $required) {
            $this->assertContains($required, $files);
        }

        $passJson = json_decode((string) $zip->getFromName('pass.json'), true);
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $signature = (string) $zip->getFromName('signature');
        $rawPassJson = (string) $zip->getFromName('pass.json');
        $zip->close();

        // El manifest cubre pass.json con su SHA-1 real.
        $this->assertSame(sha1($rawPassJson), $manifest['pass.json']);

        // Firma en DER: estructura ASN.1 (SEQUENCE = 0x30), no S/MIME.
        $this->assertSame(0x30, ord($signature[0]));

        // Contenido del pase según PDF §9.
        $this->assertSame('BIRTH-GUID-001', $passJson['serialNumber']);
        $this->assertSame('MARÍA JOSÉ PÉREZ LÓPEZ', $passJson['generic']['primaryFields'][0]['value']);
        $this->assertSame('https://app.rnp.hn/valida/GUID-001', $passJson['barcodes'][0]['message']);
        $this->assertTrue($passJson['sharingProhibited']);
    }

    public function test_limpia_el_directorio_temporal_despues_de_generar(): void
    {
        $this->service()->generateBirthCertificatePass($this->dto());

        $this->assertSame([], glob(self::$workRoot . '/tmp/*'));
    }

    public function test_configuracion_incompleta_lanza_excepcion_generica(): void
    {
        // p12_path apunta a un directorio, no a un archivo.
        $service = $this->service(['p12_path' => self::$workRoot]);

        try {
            $service->generateBirthCertificatePass($this->dto());
            $this->fail('Debió lanzar WalletPassException.');
        } catch (WalletPassException $e) {
            $this->assertSame('apple', $e->stage());
            $this->assertSame(500, $e->httpStatus());
        }
    }

    public function test_deshabilitado_reporta_is_enabled_false(): void
    {
        $this->assertFalse($this->service(['enabled' => false])->isEnabled());
    }
}
