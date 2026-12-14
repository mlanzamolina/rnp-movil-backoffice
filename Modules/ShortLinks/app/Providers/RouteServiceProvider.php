<?php

namespace Modules\ShortLinks\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;
use Modules\ShortLinks\Http\Controllers\RedirectController;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'ShortLinks';

    public function register(): void
    {
        parent::register();

        // El subdominio corto (links.rnp.hn/{alias}) se registra en "booting", antes que
        // routes/web.php: su última ruta, la landing /{lang?}, atraparía cualquier "/{alias}".
        $this->app->booting(fn () => $this->mapDominioCorto());
    }

    public function map(): void
    {
        Route::middleware('web')->group(module_path($this->name, '/routes/web.php'));
    }

    /** Solo si shortlinks.url es un dominio sin ruta; con ruta se usa /s/{alias} (routes/web.php). */
    private function mapDominioCorto(): void
    {
        $url = (string) config('shortlinks.url');
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host || trim((string) parse_url($url, PHP_URL_PATH), '/') !== '') {
            return;
        }

        Route::domain($host)->middleware('web')->group(function () {
            // Solo en este host: la raíz del backoffice sigue mostrando su landing/login.
            Route::view('/', 'shortlinks::home');
            Route::get('{alias}', [RedirectController::class, 'show'])->where('alias', '[A-Za-z0-9_\-]{3,50}');
            Route::post('{alias}', [RedirectController::class, 'unlock'])->where('alias', '[A-Za-z0-9_\-]{3,50}')
                ->middleware(['xss', 'throttle:10,1']);
        });
    }
}
