<?php

namespace App\DataTransferObjects\Wallet;

/**
 * Datos mínimos de la certificación de nacimiento necesarios para
 * construir los pases de Apple y Google Wallet (PDF §4).
 *
 * Inmutable: se construye una sola vez desde la fuente oficial.
 */
final readonly class BirthCertificateData
{
    public function __construct(
        public string $dni,
        public string $guid,
        public string $fullName,
        public ?string $birthDate,
        public string $issuedAt,
        public string $verificationUrl,
    ) {
    }

    /**
     * Identificador estable para serialNumber (Apple) / objectId (Google)
     * y para claves de cache. No expone el DNI.
     */
    public function serial(): string
    {
        return preg_replace('/[^A-Za-z0-9_.\-]/', '_', $this->guid);
    }

    /**
     * DNI enmascarado para logs: solo los últimos 4 dígitos.
     */
    public function maskedDni(): string
    {
        return self::maskDni($this->dni);
    }

    public static function maskDni(string $dni): string
    {
        return str_repeat('*', max(strlen($dni) - 4, 0)) . substr($dni, -4);
    }
}
