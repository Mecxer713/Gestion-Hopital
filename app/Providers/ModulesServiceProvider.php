<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Providers;

use App\Modules\Extensions;
use App\Modules\Registre;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\ServiceProvider;

class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Extensions::class);
        Registre::verifier();

        foreach (Registre::tous() as $module) {
            $this->app->register($module);
        }

        // Les pages Vue des modules sont reconnues par Inertia pendant les tests.
        config(['inertia.testing.page_paths' => [resource_path('js/Pages'), ...glob(base_path('modules/*/Pages'))]]);
    }

    public function boot(): void
    {
        // Les fabriques restent dans database/factories, quel que soit le module du modèle.
        Factory::guessFactoryNamesUsing(fn (string $modele) => 'Database\\Factories\\' . class_basename($modele) . 'Factory');
    }
}
