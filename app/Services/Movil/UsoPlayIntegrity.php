<?php

namespace App\Services\Movil;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Uso diario de Play Integrity. Google da por defecto 10.000 por día en cada una de dos
 * bolsas separadas: descifrados en sus servidores (los hace este backend, uno por cada
 * sesión de Android) y preparaciones del proveedor de tokens (las hace el teléfono).
 * https://developer.android.com/google/play/integrity/setup
 *
 * Los contadores viven en caché y son aproximados: el store `file` no incrementa de forma
 * atómica y `cache:clear` los reinicia. Sirven para ver la tendencia y avisar antes de
 * llegar al tope; la cifra exacta es la de Google Cloud Console.
 *
 * Reinicio: la documentación de Play Integrity no dice a qué hora se reinicia el límite
 * diario. Se usa la regla general de las cuotas por día de Google Cloud, medianoche del
 * Pacífico (https://cloud.google.com/docs/quotas/overview).
 */
class UsoPlayIntegrity
{
    private const ZONA = 'America/Los_Angeles';
    private const DOS_DIAS = 172800;

    /** Una llamada a decodeIntegrityToken, haya salido bien o mal. */
    public static function registrarVerificacion(): void
    {
        self::sumar('verificaciones');
    }

    /** Google rechazó decodeIntegrityToken por cuota (HTTP 429 / RESOURCE_EXHAUSTED). */
    public static function registrarCuotaAgotada(): void
    {
        self::sumar('cuota_servidor');
    }

    /** Una IP reportó que Play Integrity le dio TOO_MANY_REQUESTS en el teléfono (X-Diagnostico: E103-16). */
    public static function registrarCuotaEnTelefono(): void
    {
        self::sumar('cuota_telefono');
    }

    /**
     * @return array{verificaciones: int, disponibles: int, cuota_servidor: int, cuota_telefono: int,
     *               limite: int, porcentaje: int, reinicio: \Illuminate\Support\Carbon}
     */
    public static function hoy(): array
    {
        $limite = max(1, (int) config('movil.play_integrity.cuota_diaria', 10000));
        $verificaciones = self::leer('verificaciones');

        return [
            'verificaciones' => $verificaciones,
            'disponibles' => max(0, $limite - $verificaciones),
            'cuota_servidor' => self::leer('cuota_servidor'),
            'cuota_telefono' => self::leer('cuota_telefono'),
            'limite' => $limite,
            'porcentaje' => min(100, (int) floor($verificaciones * 100 / $limite)),
            // Próxima medianoche del Pacífico, en hora de Honduras.
            'reinicio' => now(self::ZONA)->addDay()->startOfDay()->setTimezone('America/Tegucigalpa'),
        ];
    }

    private static function clave(string $contador): string
    {
        return "play_integrity:$contador:" . now(self::ZONA)->format('Ymd');
    }

    private static function sumar(string $contador): void
    {
        // Llevar la cuenta nunca debe impedir una verificación.
        try {
            $clave = self::clave($contador);
            Cache::add($clave, 0, self::DOS_DIAS);
            Cache::increment($clave);
        } catch (Throwable) {
        }
    }

    private static function leer(string $contador): int
    {
        try {
            return (int) Cache::get(self::clave($contador), 0);
        } catch (Throwable) {
            return 0;
        }
    }
}
