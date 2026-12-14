<?php

namespace App\Services\Wallet;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Exceptions\WalletPassException;
use App\Repositories\BirthCertificateRepositoryInterface;
use App\Services\Wallet\Contracts\ApplePassGeneratorInterface;
use App\Services\Wallet\Contracts\GoogleWalletPassGeneratorInterface;
use Illuminate\Support\Facades\Log;

/**
 * Orquestador de la generación de pases Wallet para la certificación
 * de nacimiento (PDF §8).
 *
 * Coordina: consulta de datos oficiales (repositorio) y generación de
 * ambos pases (Apple y Google) vía contratos. No conoce detalles de
 * firma ni de la fuente de datos.
 */
class WalletPassService
{
    public function __construct(
        private readonly BirthCertificateRepositoryInterface $certificates,
        private readonly ApplePassGeneratorInterface $apple,
        private readonly GoogleWalletPassGeneratorInterface $google,
        private readonly WalletPassCache $cache,
    ) {
    }

    /**
     * Genera ambos pases para el DNI indicado.
     *
     * @param string $dni Número de identidad ya validado (13 dígitos).
     *
     * @return array{apple: ?string, google: ?string}|null
     *         null cuando el DNI no tiene certificación disponible.
     *         Cada plataforma deshabilitada se devuelve como null.
     *
     * @throws WalletPassException Si falla la fuente de datos o la
     *                             generación de algún pase.
     */
    public function birthCertificatePass(string $dni): ?array
    {
        $cached = $this->cache->get($dni);

        if ($cached !== null) {
            Log::info('Wallet: pases servidos desde cache.', [
                'dni' => BirthCertificateData::maskDni($dni),
            ]);

            return $cached;
        }

        $certificate = $this->certificates->findAvailableBirthCertificate($dni);

        if ($certificate === null) {
            return null;
        }

        $result = [
            'apple' => $this->apple->isEnabled()
                ? $this->apple->generateBirthCertificatePass($certificate)
                : null,
            'google' => $this->google->isEnabled()
                ? $this->google->generateBirthCertificateSaveUrl($certificate)
                : null,
        ];

        // Solo se cachea si al menos una plataforma generó pase: un
        // resultado vacío (plataformas deshabilitadas) no debe quedar
        // congelado hasta el TTL cuando se habiliten después.
        if ($result['apple'] !== null || $result['google'] !== null) {
            $this->cache->put($dni, $result);
        }

        Log::info('Wallet: pases generados.', [
            'dni' => $certificate->maskedDni(),
            'serial' => $certificate->serial(),
            'apple' => $result['apple'] !== null,
            'google' => $result['google'] !== null,
        ]);

        return $result;
    }
}
