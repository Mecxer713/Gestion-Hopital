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
use App\Support\Etiquette;
use Modules\Stock\Models\Produit;
use Modules\Stock\Services\StatistiquesStock;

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
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'VALIDATE' => 'Faire l\'inventaire', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ EXPORT', 'Médecin' => 'READ', 'Pharmacien' => 'READ CREATE UPDATE DELETE VALIDATE EXPORT IMPORT'],
            ],
            'FOURNISSEURS' => [
                'libelle' => 'Fournisseurs',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ EXPORT', 'Pharmacien' => 'READ CREATE UPDATE DELETE EXPORT IMPORT', 'Responsable RH' => 'READ CREATE UPDATE DELETE'],
            ],
            'COMMANDES' => [
                'libelle' => 'Commandes',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ EXPORT', 'Pharmacien' => 'READ CREATE UPDATE DELETE EXPORT'],
            ],
            'RECEPTIONS' => [
                'libelle' => 'Réceptions',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ EXPORT', 'Pharmacien' => 'READ CREATE UPDATE DELETE EXPORT'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'stock.natures' => ['libelle' => 'Natures de produit', 'options' => Produit::NATURES, 'fixes' => ['Médicament']],
            'stock.unites' => ['libelle' => 'Unités de mesure', 'options' => ['Pièce', 'Litres', 'Kg', 'Mg'], 'fixes' => ['Pièce']],
        ];
    }

    public static function menu(): array
    {
        $entree = fn (string $nom, string $route, string $icone, int $ordre) => [
            'section' => 'pharmacy', 'nom' => $nom, 'route' => $route, 'icone' => $icone, 'ordre' => $ordre,
        ];

        return [
            $entree('pharmacy', 'produits.index', 'Pill', 251),
            $entree('suppliers', 'fournisseurs.index', 'Truck', 252),
            $entree('purchases', 'commandes.index', 'ShoppingCart', 253),
            $entree('receptions', 'receptions.index', 'ClipboardList', 254),
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'stock', fn () => new StatistiquesStock);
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
        Extensions::ajouter('etiquettes', 'produit', fn () => [
            'titre' => 'Produit en rayon', 'module' => 'Stock', 'droit' => 'PRODUITS:READ', 'largeur' => 50, 'hauteur' => 30,
            'champs' => ['designation' => 'Désignation', 'code' => 'Code du produit', 'lot' => 'Prochain lot', 'peremption' => 'Prochaine péremption', 'unite' => 'Unité', 'localisation' => 'Rayon', 'prix' => 'Prix'],
            'exemple' => ['designation' => 'Paracétamol 500 mg', 'code' => 'PRD-001', 'lot' => 'B778', 'peremption' => '09/2027', 'unite' => 'Pièce', 'localisation' => 'Rayon A2', 'prix' => '0.50'],
            'elements' => [Etiquette::texte('{designation}', 2, 2, 46, 8, 9, true), Etiquette::code('code128', '{code}', 2, 11, 46, 8), Etiquette::texte('{code}  {localisation}', 2, 20, 46, 3.5, 7), Etiquette::texte('Lot {lot}, périme {peremption}', 2, 24.5, 46, 3.5, 7)],
            'donnees' => function (int $id) {
                $p = Produit::findOrFail($id);
                $lot = $p->lots()->disponibles()->first();

                return [['designation' => $p->designation_prod, 'code' => $p->id_prod, 'lot' => $lot?->numero_lot, 'peremption' => $lot?->date_peremption?->format('m/Y'), 'unite' => $p->unite_mesure, 'localisation' => $p->localisation, 'prix' => $p->prix_unitaire]];
            },
        ]);
    }
}
