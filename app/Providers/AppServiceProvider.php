<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Barryvdh\Snappy\Facades\SnappyPdf; // <<<<<<<<<< Importante

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        // Paginate con Bootstrap 5
        Paginator::useBootstrapFive();

        // Forzar carpeta temporal de Snappy a storage/tmp
        SnappyPdf::setTemporaryFolder(storage_path('tmp'));
    }
}
