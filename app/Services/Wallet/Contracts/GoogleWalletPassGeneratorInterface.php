<?php

namespace App\Services\Wallet\Contracts;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Exceptions\WalletPassException;

/**
 * Generador del enlace "Save to Google Wallet" (JWT RS256) para la
 * certificación de nacimiento.
 */
interface GoogleWalletPassGeneratorInterface
{
    /**
     * Indica si la plataforma está habilitada y correctamente
     * configurada (issuer, clase, cuenta de servicio).
     */
    public function isEnabled(): bool;

    /**
     * Genera y firma el GenericObject como JWT y devuelve el enlace
     * https://pay.google.com/gp/v/save/<jwt>.
     *
     * @throws WalletPassException Si la construcción o firma falla
     *                             (stage: google).
     */
    public function generateBirthCertificateSaveUrl(BirthCertificateData $certificate): string;
}
