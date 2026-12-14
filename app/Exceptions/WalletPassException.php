<?php

namespace App\Exceptions;

use Exception;
use Throwable;

/**
 * Excepción de dominio de la funcionalidad Pases Wallet.
 *
 * Su mensaje es técnico y para logs internos; el controller responde al
 * cliente con mensajes genéricos y el HTTP status sugerido. La etapa
 * (stage) permite trazabilidad: data / apple / google / cache.
 */
class WalletPassException extends Exception
{
    private function __construct(
        string $message,
        private readonly string $stage,
        private readonly int $httpStatus,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * No se pudo consultar la fuente oficial de datos (WS institucional).
     */
    public static function dataSourceUnavailable(?Throwable $previous = null): self
    {
        return new self(
            'No se pudo consultar la fuente de datos de la certificación de nacimiento.',
            'data',
            502,
            $previous,
        );
    }

    /**
     * La fuente respondió, pero falta un dato obligatorio del pase
     * (los datos nunca se inventan).
     */
    public static function incompleteData(string $missing): self
    {
        return new self(
            "La fuente de datos no proporcionó un dato obligatorio del pase: {$missing}.",
            'data',
            502,
        );
    }

    /**
     * Falló la construcción o firma del pase de una plataforma
     * (stage: apple | google). La razón es para logs internos.
     */
    public static function signingFailed(string $platform, string $reason, ?Throwable $previous = null): self
    {
        return new self(
            "Fallo generando el pase {$platform}: {$reason}",
            $platform,
            500,
            $previous,
        );
    }

    public function stage(): string
    {
        return $this->stage;
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }
}
