<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Stock\Models\Produit;

class StockModule extends Module
{
    public static function description(): string
    {
        return 'Produits, lots et péremptions, fournisseurs, commandes et réceptions.';
    }

    public static function droits(): array
    {
        return [
            'PRODUITS' => [
                'libelle' => 'Stock de la pharmacie',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'VALIDATE' => 'Faire l\'inventaire'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Médecin' => 'READ', 'Pharmacien' => 'READ CREATE UPDATE DELETE VALIDATE'],
            ],
            'FOURNISSEURS' => [
                'libelle' => 'Fournisseurs',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Pharmacien' => 'READ CREATE UPDATE DELETE', 'Responsable RH' => 'READ CREATE UPDATE DELETE'],
            ],
            'COMMANDES' => [
                'libelle' => 'Commandes',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Pharmacien' => 'READ CREATE UPDATE DELETE'],
            ],
            'RECEPTIONS' => [
                'libelle' => 'Réceptions',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Pharmacien' => 'READ CREATE UPDATE DELETE'],
            ],
        ];
    }

    public static function menu(): array
    {
        $entree = fn (string $nom, string $route, string $icone, string $couleur, int $ordre) => [
            'section' => 'administration', 'nom' => $nom, 'route' => $route, 'icone' => $icone, 'couleur' => $couleur, 'ordre' => $ordre,
        ];

        return [
            $entree('pharmacy', 'produits.index', 'Pill', 'text-rose-500', 370),
            $entree('suppliers', 'fournisseurs.index', 'Truck', 'text-secondary-500', 371),
            $entree('purchases', 'commandes.index', 'ShoppingCart', 'text-secondary-500', 372),
            $entree('receptions', 'receptions.index', 'ClipboardList', 'text-secondary-500', 373),
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('tableau', 'stock', function (array $mois, $user) {
            if (! $user->can('PRODUITS:READ')) {
                return null;
            }
            // Quantités et seuils sont stockés en texte : la comparaison se fait en PHP.
            $produits = Produit::get(['id', 'quantite', 'seuil_min', 'date_expiration']);

            return ['alertes_stock' => [
                'stock_faible' => $produits->filter(fn ($p) => (int) $p->quantite <= (int) $p->seuil_min)->count(),
                'perimes' => $produits->filter(fn ($p) => $p->date_expiration && $p->date_expiration < now()->toDateString())->count(),
            ]];
        });
    }
}
