<?php

namespace App\Services\Wallet\Contracts;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Exceptions\WalletPassException;

/**
 * Generador del pase de Apple Wallet (.pkpass) para la
 * certificación de nacimiento.
 */
interface ApplePassGeneratorInterface
{
    /**
     * Indica si la plataforma está habilitada y correctamente
     * configurada (certificados, llaves, assets).
     */
    public function isEnabled(): bool;

    /**
     * Genera el pase firmado y devuelve, según configuración
     * (wallet.apple.return_mode):
     *  - base64: el archivo .pkpass codificado en Base64, o
     *  - url:    una URL HTTPS que lo sirve con
     *            Content-Type application/vnd.apple.pkpass.
     *
     * @throws WalletPassException Si la construcción o firma falla
     *                             (stage: apple).
     */
    public function generateBirthCertificatePass(BirthCertificateData $certificate): string;
}
