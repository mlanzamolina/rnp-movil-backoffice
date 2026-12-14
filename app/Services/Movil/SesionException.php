<?php

namespace App\Services\Movil;

use RuntimeException;

/** Error del contrato RNP MÓVIL: código estable + HTTP. */
class SesionException extends RuntimeException
{
    public function __construct(public readonly string $codigo, string $mensaje, public readonly int $http)
    {
        parent::__construct($mensaje);
    }
}
