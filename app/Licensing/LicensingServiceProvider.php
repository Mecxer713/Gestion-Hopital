<?php

namespace App\Licensing;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class LicensingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('favorix_license.php'), 'favorix_license');
        $this->app->singleton(LicenseClient::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('license.module', EnsureLicensedModule::class);
        if ($this->app->runningInConsole()) {
            $this->commands([Console\LicenseStatus::class, Console\LicenseActivate::class]);
        }
    }
}
