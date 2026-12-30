<?php

namespace App\Licensing;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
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
        // On the router now, and on the HTTP kernel when it is resolved later: it resets the router groups.
        $router->pushMiddlewareToGroup('web', EnforceRouteModules::class);
        $this->app->afterResolving(HttpKernel::class, function ($kernel) {
            if (method_exists($kernel, 'appendMiddlewareToGroup')) {
                $kernel->appendMiddlewareToGroup('web', EnforceRouteModules::class);
            }
        });
        if ($this->app->runningInConsole()) {
            $this->commands([Console\LicenseStatus::class, Console\LicenseActivate::class]);
        }
    }
}
