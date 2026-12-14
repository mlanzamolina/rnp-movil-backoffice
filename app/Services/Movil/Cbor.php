<?php

namespace App\Services\Movil;

use RuntimeException;

/**
 * Decodificador CBOR mínimo (RFC 8949) para los objetos de App Attest:
 * enteros, bytes, texto, arreglos, mapas, etiquetas y simples.
 * ponytail: sin flotantes ni longitud indefinida; Apple no los usa aquí.
 */
final class Cbor
{
    private int $pos = 0;

    private function __construct(private readonly string $bin)
    {
    }

    public static function decodificar(string $bin): mixed
    {
        return (new self($bin))->leer();
    }

    private function leer(): mixed
    {
        $inicial = $this->byte();
        $tipo = $inicial >> 5;
        $info = $inicial & 0x1f;

        $n = match (true) {
            $info < 24 => $info,
            $info === 24 => $this->uint(1),
            $info === 25 => $this->uint(2),
            $info === 26 => $this->uint(4),
            $info === 27 => $this->uint(8),
            default => throw new RuntimeException('CBOR: longitud indefinida no soportada'),
        };

        switch ($tipo) {
            case 0: return $n;
            case 1: return -1 - $n;
            case 2:
            case 3: return $this->bytes($n);
            case 4:
                $lista = [];
                for ($i = 0; $i < $n; $i++) {
                    $lista[] = $this->leer();
                }
                return $lista;
            case 5:
                $mapa = [];
                for ($i = 0; $i < $n; $i++) {
                    $clave = $this->leer();
                    if (!is_int($clave) && !is_string($clave)) {
                        throw new RuntimeException('CBOR: clave de mapa no soportada');
                    }
                    $mapa[$clave] = $this->leer();
                }
                return $mapa;
            case 6: return $this->leer(); // etiqueta: se ignora
            default:
                return match ($info) {
                    20 => false,
                    21 => true,
                    22, 23 => null,
                    default => throw new RuntimeException('CBOR: valor simple no soportado'),
                };
        }
    }

    private function byte(): int
    {
        if ($this->pos >= strlen($this->bin)) {
            throw new RuntimeException('CBOR truncado');
        }

        return ord($this->bin[$this->pos++]);
    }

    private function uint(int $largo): int
    {
        $v = 0;
        for ($i = 0; $i < $largo; $i++) {
            $v = ($v << 8) | $this->byte();
        }

        return $v;
    }

    private function bytes(int $n): string
    {
        if ($this->pos + $n > strlen($this->bin)) {
            throw new RuntimeException('CBOR truncado');
        }
        $s = substr($this->bin, $this->pos, $n);
        $this->pos += $n;

        return $s;
    }
}
