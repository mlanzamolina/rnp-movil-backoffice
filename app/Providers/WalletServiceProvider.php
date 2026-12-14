<?php

namespace App\Providers;

use App\Repositories\BirthCertificateRepository;
use App\Repositories\BirthCertificateRepositoryInterface;
use App\Services\Soap\RnpSoapClient;
use App\Services\Wallet\ApplePassService;
use App\Services\Wallet\Contracts\ApplePassGeneratorInterface;
use App\Services\Wallet\Contracts\GoogleWalletPassGeneratorInterface;
use App\Services\Wallet\GoogleWalletService;
use App\Services\Wallet\WalletPassCache;
use Illuminate\Support\ServiceProvider;

/**
 * Provider dedicado de la funcionalidad Pases Wallet
 * (Certificación de Nacimiento - RNP Móvil).
 *
 * Aísla el wiring de la funcionalidad: bindings del repositorio de
 * certificaciones y de los servicios de generación de pases, de modo
 * que pueda deshabilitarse o probarse sin tocar el resto del sistema.
 */
class WalletServiceProvider extends ServiceProvider
{
    /**
     * Registrar bindings del contenedor.
     */
    public function register(): void
    {
        $this->app->singleton(RnpSoapClient::class, function ($app) {
            $config = $app['config']['wallet.soap'];

            return new RnpSoapClient(
                endpoint: (string) $config['endpoint'],
                codigoInstitucion: (string) $config['codigo_institucion'],
                codigoSeguridad: (string) $config['codigo_seguridad'],
                usuarioInstitucion: (string) $config['usuario_institucion'],
                timeout: (int) ($config['timeout'] ?? 20),
            );
        });

        $this->app->bind(
            BirthCertificateRepositoryInterface::class,
            BirthCertificateRepository::class,
        );

        $this->app->singleton(ApplePassGeneratorInterface::class, function ($app) {
            return new ApplePassService((array) $app['config']['wallet.apple']);
        });

        $this->app->singleton(GoogleWalletPassGeneratorInterface::class, function ($app) {
            return new GoogleWalletService((array) $app['config']['wallet.google']);
        });

        $this->app->singleton(WalletPassCache::class, function ($app) {
            $config = (array) $app['config']['wallet.cache'];

            return new WalletPassCache(
                cache: $app['cache']->store(),
                enabled: (bool) ($config['enabled'] ?? true),
                ttlDays: (int) ($config['ttl_days'] ?? 30),
                secret: (string) $app['config']['app.key'],
            );
        });
    }

    /**
     * Bootstrapping de la funcionalidad.
     */
    public function boot(): void
    {
        //
    }
}
