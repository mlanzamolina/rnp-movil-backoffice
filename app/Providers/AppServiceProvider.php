<?php

namespace App\Providers;

use App\Services\Soap\RnpSoapClient;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Barryvdh\Snappy\Facades\SnappyPdf; // <<<<<<<<<< Importante

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Cliente único de los web services SOAP del RNP (config/soap.php).
        $this->app->singleton(RnpSoapClient::class, fn ($app) => new RnpSoapClient((array) $app['config']['soap']));
    }

    public function boot()
    {
        // Paginate con Bootstrap 5
        Paginator::useBootstrapFive();

        // Forzar carpeta temporal de Snappy a storage/tmp
        SnappyPdf::setTemporaryFolder(storage_path('tmp'));

        // RNP MÓVIL: los ajustes del panel (tabla settings, prefijo movil_) sobrescriben config/movil.php.
        \App\Services\Movil\AjustesMovil::aplicar();
    }
}
