<?php

namespace App\Services\Movil;

use Illuminate\Http\Request;

/**
 * SOLO apptest: emite sesión sin atestación para emuladores/simuladores.
 * En producción este archivo se ELIMINA en el despliegue (DispositivoController
 * usa class_exists). Nunca lo copies a producción.
 */
final class BypassPruebas
{
    public static function autoriza(Request $request): bool
    {
        $cfg = config('movil.bypass');

        return (bool) $cfg['habilitado']
            && !empty($cfg['secreto'])
            && hash_equals((string) $cfg['secreto'], (string) $request->header('X-Dev-Bypass'))
            && in_array((string) $request->input('instalacionId'), $cfg['instalaciones'], true);
    }
}
