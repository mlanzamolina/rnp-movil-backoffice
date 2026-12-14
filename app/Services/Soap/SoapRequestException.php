<?php

namespace App\Services\Soap;

use RuntimeException;
use Throwable;

/**
 * Error técnico al invocar o interpretar un web service SOAP del RNP.
 *
 * getMessage() es para logs internos; al cliente solo llega mensajeCliente().
 */
class SoapRequestException extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $accion = '', ?Throwable $previous = null)
    {
        parent::__construct($mensaje, 0, $previous);
    }

    public function mensajeCliente(): string
    {
        return $this->accion === ''
            ? 'El servicio no está disponible en este momento.'
            : "El servicio {$this->accion} no está disponible en este momento.";
    }
}
