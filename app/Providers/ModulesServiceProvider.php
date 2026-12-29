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
use App\Support\Listes;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ModulesServiceProvider extends ServiceProvider
{
    /** Paramètres d'adresse qui sont des identifiants de la base. */
    private const IDENTIFIANTS = [
        'agent', 'beneficiaire', 'chambre', 'conge', 'client', 'code', 'commande', 'consultation', 'contrat', 'couverture', 'delivrance', 'dossier', 'demande', 'diagnostic', 'entreprise', 'equipement', 'etiquette', 'formulaire', 'imprimante', 'intervention', 'maintenance', 'poste', 'priseEnCharge', 'role', 'salle', 'service', 'soin', 'visite', 'acte', 'constante', 'facture', 'fiche',
        'fournisseur', 'garde', 'grossesse', 'groupe', 'hebergement', 'hospital', 'image', 'labo', 'license', 'lien', 'modele', 'ordonnance', 'paiement', 'passage',
        'patient', 'produit', 'reception', 'rejet', 'releve', 'rendezvou', 'tarif', 'transfert', 'user',
    ];

    public function register(): void
    {
        $this->app->singleton(Extensions::class);
        $this->app->singleton(Listes::class);
        Registre::verifier();

        // Une adresse comme /patients/abc donne « page introuvable » : PostgreSQL refuse de comparer un texte à un identifiant.
        foreach (self::IDENTIFIANTS as $parametre) {
            Route::pattern($parametre, '[0-9]{1,18}');
        }

        foreach (Registre::tous() as $module) {
            $this->app->register($module);
        }

        // Les pages Vue des modules sont reconnues par Inertia pendant les tests.
        config(['inertia.testing.page_paths' => [resource_path('js/Pages'), ...glob(base_path('modules/*/Pages'))]]);
    }

    public function boot(): void
    {
        // Nom enregistré en base (journal, rôles) : il reste le même si une classe change de module.
        foreach (glob(base_path('modules/*/Models/*.php')) as $fichier) {
            $modele = basename($fichier, '.php');
            $morphes["App\\Models\\{$modele}"] = 'Modules\\' . basename(dirname($fichier, 2)) . "\\Models\\{$modele}";
        }
        Relation::morphMap($morphes ?? []);

        // Chaque route ne garde que les règles de ses propres paramètres : la liste envoyée au navigateur devient dix fois plus courte.
        $this->app->booted(function () {
            foreach (Route::getRoutes() as $route) {
                $route->wheres = array_intersect_key($route->wheres, array_flip($route->parameterNames()));
            }
        });

        // Les fabriques restent dans database/factories, quel que soit le module du modèle.
        Factory::guessFactoryNamesUsing(fn (string $modele) => 'Database\\Factories\\' . class_basename($modele) . 'Factory');
    }
}
