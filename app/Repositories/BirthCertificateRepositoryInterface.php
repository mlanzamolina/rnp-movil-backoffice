<?php

namespace App\Repositories;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Exceptions\WalletPassException;

/**
 * Fuente oficial de datos de la certificación de nacimiento
 * para la generación de pases Wallet.
 */
interface BirthCertificateRepositoryInterface
{
    /**
     * Obtiene los datos vigentes de la certificación de nacimiento del DNI.
     *
     * @param string $dni Número de identidad ya validado (13 dígitos).
     *
     * @return BirthCertificateData|null null cuando el DNI no tiene
     *                                   certificación disponible.
     *
     * @throws WalletPassException Si la fuente oficial no pudo consultarse
     *                             o devolvió datos incompletos.
     */
    public function findAvailableBirthCertificate(string $dni): ?BirthCertificateData;
}
