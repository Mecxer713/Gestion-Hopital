<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */


namespace App\Droits;

use App\Http\Controllers\ImportController;
use App\Support\Import;
use Illuminate\Support\Facades\Route;

/** Raccourci pour les routes : une action de contrôleur, un droit. */
class Acces
{
    private const ACTIONS = [
        'index' => 'READ', 'show' => 'READ', 'create' => 'CREATE', 'store' => 'CREATE', 'edit' => 'UPDATE', 'update' => 'UPDATE', 'destroy' => 'DELETE',
    ];

    /**
     * Route::resource où chaque méthode exige son droit.
     *
     * @param  array<int, string>  $methodes
     * @param  array<string, string>  $parametres
     * @param  array<string, string>  $exceptions  méthode => action, par exemple ['edit' => 'READ'] pour une page aussi ouverte en lecture
     */
    public static function ressource(string $nom, string $controleur, string $droit, array $methodes, array $parametres = [], array $exceptions = []): void
    {
        $route = Route::resource($nom, $controleur)->only($methodes)->parameters($parametres);
        foreach ($methodes as $m) {
            $route->middlewareFor($m, "can:{$droit}:" . ($exceptions[$m] ?? self::ACTIONS[$m]));
        }
    }

    /**
     * Import Excel d'une liste : son modèle et son envoi, avec le droit RESSOURCE:IMPORT.
     * À déclarer avant la ressource du même nom.
     *
     * @param  class-string<Import>  $import
     */
    public static function import(string $nom, string $import, string $droit): void
    {
        Route::get("{$nom}/import/modele", [ImportController::class, 'modele'])->name("{$nom}.import.modele")->middleware("can:{$droit}:IMPORT")->defaults('import', $import);
        Route::post("{$nom}/import", [ImportController::class, 'store'])->name("{$nom}.import")->middleware("can:{$droit}:IMPORT")->defaults('import', $import);
    }
}
