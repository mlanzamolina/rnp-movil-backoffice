<?php

namespace Tests\Unit\Movil;

use App\Services\Movil\Cbor;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class CborTest extends TestCase
{
    public function test_decodifica_mapa_bytes_texto_enteros_y_etiquetas(): void
    {
        $bin = "\xa3"
            . "\x63fmt" . "\x6fapple-appattest"
            . "\x68authData" . "\x43\x01\x02\x03"
            . "\x61n" . "\x83\x18\x64\x19\x01\x00\xc0\x20";

        $this->assertSame(
            ['fmt' => 'apple-appattest', 'authData' => "\x01\x02\x03", 'n' => [100, 256, -1]],
            Cbor::decodificar($bin)
        );
    }

    public function test_truncado_lanza_excepcion(): void
    {
        $this->expectException(RuntimeException::class);
        Cbor::decodificar("\x43\x01");
    }
}
