<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error de negocio de la API (no encontrado, ya existe, etc.).
 *
 * bootstrap/app.php la convierte en respuesta: en v2 {codigo, mensaje}
 * con el HTTP indicado; en v1 la forma histórica 422 {data, message.error}.
 */
class ApiException extends RuntimeException
{
    public function __construct(public readonly string $codigo, string $mensaje, public readonly int $http = 422)
    {
        parent::__construct($mensaje);
    }
}
