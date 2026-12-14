<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class CacheController extends Controller
{
    public function clear()
    {
        // Limpieza completa recomendada
        Artisan::call('optimize:clear');

        // Limpieza adicional de cache (por seguridad)
        Cache::flush();

        return redirect()->back()->with(
            'success',
            __('Limpieza completa del sistema realizada con éxito.')
        );
    }
}
