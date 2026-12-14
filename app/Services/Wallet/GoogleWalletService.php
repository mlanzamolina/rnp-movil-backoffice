<?php

namespace App\Services\Wallet;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Exceptions\WalletPassException;
use App\Services\Wallet\Contracts\GoogleWalletPassGeneratorInterface;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Generación del enlace "Save to Google Wallet" para la certificación
 * de nacimiento (PDF §10).
 *
 * Flujo: GenericObject -> JWT RS256 firmado con la llave privada de la
 * cuenta de servicio -> https://pay.google.com/gp/v/save/<jwt>.
 * No requiere llamada HTTP a la API de Google: el objeto viaja embebido
 * en el claim payload del JWT ("skinny JWT" con objeto completo).
 *
 * La GenericClass (class_id) debe existir previamente en la consola
 * Google Pay & Wallet; se crea una sola vez por ambiente, no por DNI.
 *
 * Nunca se registra en logs el JWT, la llave privada ni el contenido
 * del service-account.json.
 */
class GoogleWalletService implements GoogleWalletPassGeneratorInterface
{
    private const SAVE_URL_PREFIX = 'https://pay.google.com/gp/v/save/';

    /**
     * @param array<string, mixed> $config config('wallet.google')
     */
    public function __construct(private readonly array $config)
    {
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->config['enabled'] ?? false);
    }

    public function generateBirthCertificateSaveUrl(BirthCertificateData $certificate): string
    {
        $this->assertConfigured();

        try {
            $serviceAccount = $this->loadServiceAccount();
            $object = $this->buildGenericObject($certificate);
            $jwt = $this->signJwt($object, $serviceAccount);
        } catch (WalletPassException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Wallet: error inesperado generando pase Google.', [
                'stage' => 'google',
                'dni' => $certificate->maskedDni(),
                'serial' => $certificate->serial(),
                'error' => $e->getMessage(),
            ]);

            throw WalletPassException::signingFailed('google', 'error inesperado en la construcción', $e);
        }

        // El enlace se devuelve íntegro: truncarlo o re-codificarlo
        // invalida la firma del JWT (punto crítico del PDF).
        return self::SAVE_URL_PREFIX . $jwt;
    }

    /**
     * Valida configuración requerida antes de construir.
     *
     * @throws WalletPassException
     */
    private function assertConfigured(): void
    {
        $missing = [];

        foreach (['issuer_id', 'class_id'] as $key) {
            if (trim((string) ($this->config[$key] ?? '')) === '') {
                $missing[] = $key;
            }
        }

        $serviceAccountPath = trim((string) ($this->config['service_account_json'] ?? ''));

        if ($serviceAccountPath === '') {
            $missing[] = 'service_account_json';
        } elseif (!is_file($serviceAccountPath)) {
            $missing[] = 'service_account_json (no es un archivo: revisar ruta y permisos de lectura)';
        }

        if ($missing !== []) {
            Log::error('Wallet: configuración Google incompleta.', [
                'stage' => 'google',
                'faltantes' => $missing,
            ]);

            throw WalletPassException::signingFailed('google', 'configuración incompleta');
        }
    }

    /**
     * Lee client_email y private_key de la cuenta de servicio.
     *
     * @return array{client_email: string, private_key: string}
     *
     * @throws WalletPassException
     */
    private function loadServiceAccount(): array
    {
        $serviceAccount = json_decode(
            (string) File::get((string) $this->config['service_account_json']),
            true,
        );

        $clientEmail = trim((string) ($serviceAccount['client_email'] ?? ''));
        $privateKey = trim((string) ($serviceAccount['private_key'] ?? ''));

        if ($clientEmail === '' || $privateKey === '') {
            throw WalletPassException::signingFailed(
                'google',
                'service-account.json sin client_email o private_key',
            );
        }

        return ['client_email' => $clientEmail, 'private_key' => $privateKey];
    }

    /**
     * GenericObject de la certificación (PDF §10). El id combina
     * issuer y serial derivado del GUID: regenerar el pase para el
     * mismo certificado actualiza el mismo objeto en Google Wallet.
     *
     * @return array<string, mixed>
     */
    private function buildGenericObject(BirthCertificateData $certificate): array
    {
        $object = [
            'id' => $this->config['issuer_id'] . '.birth_' . $certificate->serial(),
            'classId' => (string) $this->config['class_id'],
            'state' => 'ACTIVE',
            'cardTitle' => $this->localized((string) ($this->config['card_title'] ?? 'Certificación de Nacimiento')),
            'header' => $this->localized($certificate->fullName),
            'hexBackgroundColor' => (string) ($this->config['background_color'] ?? '#0B4278'),
            'textModulesData' => [
                [
                    'id' => 'dni',
                    'header' => 'DNI',
                    'body' => $certificate->dni,
                ],
                [
                    'id' => 'fecha_emision',
                    'header' => 'Fecha de emisión',
                    'body' => $certificate->issuedAt,
                ],
            ],
            'barcode' => [
                'type' => 'QR_CODE',
                'value' => $certificate->verificationUrl,
                'alternateText' => 'Verificar certificación',
            ],
        ];

        if ($certificate->birthDate !== null) {
            $object['textModulesData'][] = [
                'id' => 'fecha_nacimiento',
                'header' => 'Fecha de nacimiento',
                'body' => $certificate->birthDate,
            ];
        }

        $logoUrl = trim((string) ($this->config['logo_url'] ?? ''));

        if ($logoUrl !== '') {
            $object['logo'] = [
                'sourceUri' => ['uri' => $logoUrl],
                'contentDescription' => $this->localized('Logo RNP'),
            ];
        }

        return $object;
    }

    /**
     * Firma el JWT "Save to Google Wallet" (RS256).
     *
     * @param array<string, mixed> $object
     * @param array{client_email: string, private_key: string} $serviceAccount
     *
     * @throws WalletPassException
     */
    private function signJwt(array $object, array $serviceAccount): string
    {
        $claims = [
            'iss' => $serviceAccount['client_email'],
            'aud' => 'google',
            'typ' => 'savetowallet',
            'iat' => time(),
            'origins' => array_values((array) ($this->config['origins'] ?? [])),
            'payload' => [
                'genericObjects' => [$object],
            ],
        ];

        try {
            return JWT::encode($claims, $serviceAccount['private_key'], 'RS256');
        } catch (Throwable $e) {
            // El mensaje de la librería no incluye material sensible,
            // pero jamás se registra la llave ni el JWT resultante.
            throw WalletPassException::signingFailed(
                'google',
                'firma RS256 falló (¿private_key inválida en service-account.json?)',
                $e,
            );
        }
    }

    /**
     * Estructura LocalizedString requerida por la API Generic
     * (defaultValue en español).
     *
     * @return array{defaultValue: array{language: string, value: string}}
     */
    private function localized(string $value): array
    {
        return [
            'defaultValue' => [
                'language' => 'es',
                'value' => $value,
            ],
        ];
    }
}
