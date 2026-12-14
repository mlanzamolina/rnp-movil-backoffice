<?php

namespace App\Services\Wallet;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Exceptions\WalletPassException;
use App\Services\Wallet\Contracts\ApplePassGeneratorInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

/**
 * Generación del pase de Apple Wallet (.pkpass) para la certificación
 * de nacimiento (PDF §9).
 *
 * Flujo: pass.json -> assets -> manifest.json (SHA-1) -> signature
 * (PKCS#7 detached en DER con certificado Pass Type ID + WWDR) ->
 * ZIP .pkpass. La firma usa openssl_pkcs7_sign() de PHP (portable
 * Windows/Linux, sin binario externo) extrayendo el DER del S/MIME.
 *
 * Credenciales soportadas: bundle .p12 (prioridad) o par PEM.
 * Nunca se registra en logs el contenido de pass.json, el Base64 del
 * paquete ni material criptográfico.
 */
class ApplePassService implements ApplePassGeneratorInterface
{
    /**
     * @param array<string, mixed> $config config('wallet.apple')
     */
    public function __construct(private readonly array $config)
    {
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->config['enabled'] ?? false);
    }

    public function generateBirthCertificatePass(BirthCertificateData $certificate): string
    {
        $this->assertConfigured();

        $workDir = rtrim((string) $this->config['tmp_path'], '/\\') . DIRECTORY_SEPARATOR . Str::uuid();
        File::ensureDirectoryExists($workDir, 0700);

        try {
            $this->writePassJson($workDir, $certificate);
            $this->copyAssets($workDir);
            $this->writeManifest($workDir);
            $this->signManifest($workDir);

            $pkpassPath = $workDir . DIRECTORY_SEPARATOR . 'certificado.pkpass';
            $this->buildPackage($workDir, $pkpassPath);

            return $this->deliver($pkpassPath, $certificate);
        } catch (WalletPassException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Wallet: error inesperado generando pase Apple.', [
                'stage' => 'apple',
                'dni' => $certificate->maskedDni(),
                'serial' => $certificate->serial(),
                'error' => $e->getMessage(),
            ]);

            throw WalletPassException::signingFailed('apple', 'error inesperado en la construcción', $e);
        } finally {
            // Limpieza de temporales: el paquete y sus fuentes nunca
            // quedan en tmp, incluso ante errores.
            File::deleteDirectory($workDir);
        }
    }

    /**
     * Valida configuración y archivos requeridos antes de construir.
     *
     * @throws WalletPassException
     */
    private function assertConfigured(): void
    {
        $missing = [];

        foreach (['pass_type_id', 'team_id', 'organization', 'description'] as $key) {
            if (trim((string) ($this->config[$key] ?? '')) === '') {
                $missing[] = $key;
            }
        }

        $p12 = trim((string) ($this->config['p12_path'] ?? ''));
        $pem = trim((string) ($this->config['cert_path'] ?? ''));

        if ($p12 !== '' && !is_file($p12)) {
            $missing[] = 'p12_path (no es un archivo: revisar que incluya el nombre del .p12)';
        }

        if ($p12 === '' && $pem === '') {
            $missing[] = 'credenciales (p12_path o cert_path/key_path)';
        }

        if ($p12 === '' && $pem !== '') {
            if (!is_file($pem)) {
                $missing[] = 'cert_path (archivo inexistente)';
            }
            if (!is_file((string) ($this->config['key_path'] ?? ''))) {
                $missing[] = 'key_path (archivo inexistente)';
            }
        }

        $wwdr = trim((string) ($this->config['wwdr_path'] ?? ''));
        if ($wwdr === '' || !is_file($wwdr)) {
            $missing[] = 'wwdr_path (cadena WWDR de Apple)';
        }

        $icon = rtrim((string) ($this->config['assets_path'] ?? ''), '/\\') . DIRECTORY_SEPARATOR . 'icon.png';
        if (!is_file($icon)) {
            $missing[] = 'assets_path/icon.png (obligatorio para Apple Wallet)';
        }

        if ($missing !== []) {
            Log::error('Wallet: configuración Apple incompleta.', [
                'stage' => 'apple',
                'faltantes' => $missing,
            ]);

            throw WalletPassException::signingFailed('apple', 'configuración incompleta');
        }
    }

    private function writePassJson(string $workDir, BirthCertificateData $certificate): void
    {
        $backFields = [
            [
                'key' => 'verificacion',
                'label' => 'Verificación',
                'value' => $certificate->verificationUrl,
            ],
        ];

        if ($certificate->birthDate !== null) {
            $backFields[] = [
                'key' => 'nacimiento',
                'label' => 'Fecha de nacimiento',
                'value' => $certificate->birthDate,
            ];
        }

        $barcode = [
            'format' => 'PKBarcodeFormatQR',
            'message' => $certificate->verificationUrl,
            'messageEncoding' => 'iso-8859-1',
        ];

        $pass = [
            'formatVersion' => 1,
            'passTypeIdentifier' => (string) $this->config['pass_type_id'],
            'serialNumber' => 'BIRTH-' . $certificate->serial(),
            'teamIdentifier' => (string) $this->config['team_id'],
            'organizationName' => (string) $this->config['organization'],
            'description' => (string) $this->config['description'],
            'logoText' => (string) ($this->config['logo_text'] ?? 'RNP'),
            'foregroundColor' => (string) ($this->config['foreground_color'] ?? 'rgb(255,255,255)'),
            'backgroundColor' => (string) ($this->config['background_color'] ?? 'rgb(11,66,120)'),
            'labelColor' => (string) ($this->config['label_color'] ?? 'rgb(255,255,255)'),
            'sharingProhibited' => true,
            'generic' => [
                'primaryFields' => [
                    ['key' => 'nombre', 'label' => 'Nombre', 'value' => $certificate->fullName],
                ],
                'secondaryFields' => [
                    ['key' => 'dni', 'label' => 'DNI', 'value' => $certificate->dni],
                    ['key' => 'tipo', 'label' => 'Documento', 'value' => 'Certificación de nacimiento'],
                ],
                'auxiliaryFields' => [
                    ['key' => 'fecha', 'label' => 'Fecha de emisión', 'value' => $certificate->issuedAt],
                ],
                'backFields' => $backFields,
            ],
            'barcode' => $barcode,
            'barcodes' => [$barcode],
        ];

        $json = json_encode($pass, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            throw WalletPassException::signingFailed('apple', 'no se pudo serializar pass.json');
        }

        File::put($workDir . DIRECTORY_SEPARATOR . 'pass.json', $json);
    }

    private function copyAssets(string $workDir): void
    {
        $assetsPath = rtrim((string) $this->config['assets_path'], '/\\');

        foreach (['icon.png', 'icon@2x.png', 'logo.png', 'logo@2x.png', 'strip.png', 'strip@2x.png'] as $asset) {
            $source = $assetsPath . DIRECTORY_SEPARATOR . $asset;

            if (is_file($source)) {
                File::copy($source, $workDir . DIRECTORY_SEPARATOR . $asset);
            }
        }
    }

    /**
     * manifest.json: SHA-1 de cada archivo del paquete
     * (excepto el propio manifest y la firma).
     */
    private function writeManifest(string $workDir): void
    {
        $manifest = [];

        foreach (File::files($workDir) as $file) {
            $manifest[$file->getFilename()] = sha1_file($file->getPathname());
        }

        $json = json_encode($manifest, JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            throw WalletPassException::signingFailed('apple', 'no se pudo serializar manifest.json');
        }

        File::put($workDir . DIRECTORY_SEPARATOR . 'manifest.json', $json);
    }

    /**
     * Firma manifest.json (PKCS#7 detached, binario) y produce el
     * archivo "signature" en DER.
     */
    private function signManifest(string $workDir): void
    {
        [$cert, $key] = $this->loadCredentials();

        $manifestPath = $workDir . DIRECTORY_SEPARATOR . 'manifest.json';
        $smimePath = $workDir . DIRECTORY_SEPARATOR . 'signature.smime';

        $signed = openssl_pkcs7_sign(
            $manifestPath,
            $smimePath,
            $cert,
            $key,
            [],
            PKCS7_BINARY | PKCS7_DETACHED,
            (string) $this->config['wwdr_path'],
        );

        if (!$signed) {
            throw WalletPassException::signingFailed('apple', $this->opensslErrors('openssl_pkcs7_sign falló'));
        }

        $smime = (string) File::get($smimePath);
        File::delete($smimePath);

        // El S/MIME multipart contiene la firma como adjunto Base64
        // (smime.p7s); se extrae y decodifica a DER.
        if (!preg_match('/filename="smime\.p7s"(?:\r?\n)+([A-Za-z0-9+\/=\r\n]+)/', $smime, $matches)) {
            throw WalletPassException::signingFailed('apple', 'no se encontró smime.p7s en la salida de la firma');
        }

        $der = base64_decode((string) preg_replace('/\s+/', '', $matches[1]), true);

        if ($der === false || $der === '') {
            throw WalletPassException::signingFailed('apple', 'la firma extraída no es Base64 válido');
        }

        File::put($workDir . DIRECTORY_SEPARATOR . 'signature', $der);
    }

    /**
     * Carga certificado y llave privada desde el .p12 (prioridad) o el
     * par PEM configurado.
     *
     * @return array{0: string, 1: array{0: string, 1: string}|string}
     */
    private function loadCredentials(): array
    {
        $p12Path = trim((string) ($this->config['p12_path'] ?? ''));

        if ($p12Path !== '') {
            $p12Content = (string) File::get($p12Path);
            $credentials = [];

            if (!openssl_pkcs12_read($p12Content, $credentials, (string) ($this->config['p12_password'] ?? ''))) {
                throw WalletPassException::signingFailed('apple', $this->opensslErrors('no se pudo leer el .p12 (¿password incorrecto?)'));
            }

            return [$credentials['cert'], $credentials['pkey']];
        }

        return [
            'file://' . $this->config['cert_path'],
            ['file://' . $this->config['key_path'], (string) ($this->config['key_password'] ?? '')],
        ];
    }

    private function buildPackage(string $workDir, string $pkpassPath): void
    {
        $zip = new ZipArchive();

        if ($zip->open($pkpassPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw WalletPassException::signingFailed('apple', 'no se pudo crear el ZIP .pkpass');
        }

        foreach (File::files($workDir) as $file) {
            if ($file->getFilename() === 'certificado.pkpass') {
                continue;
            }

            $zip->addFile($file->getPathname(), $file->getFilename());
        }

        if (!$zip->close()) {
            throw WalletPassException::signingFailed('apple', 'no se pudo cerrar el ZIP .pkpass');
        }
    }

    /**
     * Entrega según return_mode: contenido Base64 (default) o URL HTTPS
     * que sirve el archivo persistido en passes_path.
     */
    private function deliver(string $pkpassPath, BirthCertificateData $certificate): string
    {
        if (($this->config['return_mode'] ?? 'base64') !== 'url') {
            return base64_encode((string) File::get($pkpassPath));
        }

        $publicBase = rtrim(trim((string) ($this->config['public_base_url'] ?? '')), '/');

        if ($publicBase === '') {
            throw WalletPassException::signingFailed('apple', 'return_mode=url requiere public_base_url');
        }

        $fileName = 'BIRTH-' . $certificate->serial() . '.pkpass';
        $storedPath = rtrim((string) $this->config['passes_path'], '/\\') . DIRECTORY_SEPARATOR . $fileName;

        File::ensureDirectoryExists(dirname($storedPath), 0700);
        File::copy($pkpassPath, $storedPath);

        return $publicBase . '/' . $fileName;
    }

    /**
     * Resumen de la cola de errores de OpenSSL para logs internos
     * (nunca se expone al cliente).
     */
    private function opensslErrors(string $prefix): string
    {
        $errors = [];

        while (($error = openssl_error_string()) !== false) {
            $errors[] = $error;
        }

        return $prefix . ($errors !== [] ? ': ' . implode(' | ', array_slice($errors, 0, 3)) : '');
    }
}
