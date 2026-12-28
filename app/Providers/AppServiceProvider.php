<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Providers;

use App\Droits\Droits;
use Illuminate\Support\Facades\Vite;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Droits::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        if ($proxies = config('app.proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Droit au format RESSOURCE:ACTION : la réponse vient toujours des droits de l'hôpital.
        Gate::before(function ($user, $ability) {
            if (preg_match(Droits::FORMAT, $ability)) {
                return app(Droits::class)->a($user, $ability);
            }

            return $user->hasRole('Admin') ? true : null;
        });
    }
}
