<?php

namespace Modules\ShortLinks\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

/** Registra config (shortlinks.*), vistas (shortlinks::), migraciones y rutas del módulo. */
class ShortLinksServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'ShortLinks';

    protected string $nameLower = 'shortlinks';

    protected array $providers = [
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        // También aquí (no solo en boot): las rutas del subdominio corto se registran
        // antes del boot y necesitan shortlinks.url.
        $this->registerConfig();
        parent::register();
    }
}
