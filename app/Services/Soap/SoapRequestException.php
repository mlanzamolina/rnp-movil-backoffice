<?php

namespace App\Services\Soap;

use RuntimeException;

/**
 * Error técnico al invocar o interpretar el servicio SOAP institucional.
 *
 * Su mensaje es para logs internos; nunca debe exponerse al cliente.
 */
class SoapRequestException extends RuntimeException
{
}
