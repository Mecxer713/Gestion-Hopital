<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Un module est un dossier de modules/ avec sa classe *Module. Tout le reste est
 * facultatif et chargé d'après sa place : routes.php, api.php, config.php,
 * Database/Migrations, views, Pages, lang.
 */
abstract class Module extends ServiceProvider
{
    /** Ce que fait le module, en une phrase. */
    abstract public static function description(): string;

    /**
     * Modules dont celui-ci utilise le code. Un module absent de cette liste ne doit pas
     * être importé : tests/Unit/ArchitectureTest.php le vérifie.
     *
     * @return array<int, class-string<Module>>
     */
    public static function dependances(): array
    {
        return [];
    }

    /** Un module obligatoire ne peut pas être désactivé. */
    public static function obligatoire(): bool
    {
        return false;
    }

    /**
     * Droits du module, par ressource. Chaque action devient un droit « RESSOURCE:ACTION » que
     * chaque hôpital règle ensuite. « roles » donne les droits de départ ; le rôle Admin reçoit
     * tout, sauf « sauf_admin ». « clinique » protège le secret médical et le service du patient,
     * « plateforme » réserve la ressource au SuperAdmin.
     *
     * @return array<string, array{libelle: string, actions: array<string, string>, roles?: array<string, string>, sauf_admin?: string, clinique?: bool, plateforme?: bool}>
     */
    public static function droits(): array
    {
        return [];
    }

    /**
     * Entrées du menu latéral. Une entrée apparaît si la personne peut ouvrir sa page.
     *
     * @return array<int, array{section: string, nom: string, route: string, icone: string, ordre: int}>
     */
    public static function menu(): array
    {
        return [];
    }

    /**
     * Listes de choix que chaque hôpital peut compléter à l'écran (App\Support\Listes). « options » : au
     * départ ; « fixes » : celles dont le logiciel se sert, impossibles à masquer. 60 lettres au plus.
     *
     * @return array<string, array{libelle: string, options: array<int, string>, fixes?: array<int, string>, aide?: string}>
     */
    public static function listes(): array
    {
        return [];
    }

    /** Branche le module sur les autres : relations, extensions, tâches planifiées. */
    protected function demarrer(): void {}

    public static function nom(): string
    {
        return preg_replace('/Module$/', '', class_basename(static::class));
    }

    /** Code du module dans le catalogue de licences FAVORIX (« SoinsInfirmiers » → « soins-infirmiers », « RH » → « rh »). */
    public static function codeLicence(): string
    {
        return strtolower((string) preg_replace('/(?<=[a-z])(?=[A-Z])/', '-', static::nom()));
    }

    public static function chemin(string $suite = ''): string
    {
        return base_path('modules/' . static::nom() . ($suite ? "/{$suite}" : ''));
    }

    public function register(): void
    {
        if (is_file($config = static::chemin('config.php'))) {
            $this->mergeConfigFrom($config, strtolower(static::nom()));
        }
    }

    public function boot(): void
    {
        // Les tables existent même quand le module est coupé : le réactiver ne perd rien.
        if (is_dir($migrations = static::chemin('Database/Migrations'))) {
            $this->loadMigrationsFrom($migrations);
        }
        if (! Registre::actif(static::class)) {
            return;
        }

        if (is_dir($vues = static::chemin('views'))) {
            $this->loadViewsFrom($vues, strtolower(static::nom()));
        }
        if (! $this->app->routesAreCached()) {
            // FAVORIX LICENSE HUB : chaque module est un module de licence (contrôle inactif tant que LICENSE_ENFORCE=false).
            $licence = 'license.module:' . static::codeLicence();
            is_file($web = static::chemin('routes.php')) && Route::middleware(['web', 'auth', 'check.license', $licence])->group($web);
            is_file($public = static::chemin('public.php')) && Route::middleware('web')->group($public);
            is_file($api = static::chemin('api.php')) && Route::prefix('api')->middleware($licence)->group($api);
        }
        if ($this->app->runningInConsole() && is_dir($commandes = static::chemin('Console'))) {
            $this->commands(array_map(
                fn (string $f) => 'Modules\\' . static::nom() . '\\Console\\' . basename($f, '.php'),
                glob("{$commandes}/*.php"),
            ));
        }

        $this->demarrer();
    }
}
