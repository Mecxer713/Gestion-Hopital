<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Logistique;

use App\Droits\Droits;
use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Etiquette;
use Modules\Logistique\Models\Equipement;
use Modules\Logistique\Services\StatistiquesEquipements;
use Modules\Stock\StockModule;

class LogistiqueModule extends Module
{
    public static function description(): string
    {
        return 'Équipements et maintenance biomédicale, demandes de consommables des services servies par le stock.';
    }

    public static function dependances(): array
    {
        return [StockModule::class];
    }

    public static function droits(): array
    {
        $tous = array_fill_keys(array_diff(array_keys(Droits::ROLES), ['SuperAdmin']), '');

        return [
            'EQUIPEMENTS' => [
                'libelle' => 'Équipements',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => [...array_map(fn () => 'READ', $tous), 'Responsable RH' => 'READ CREATE UPDATE DELETE EXPORT IMPORT'],
            ],
            'MAINTENANCES' => [
                'libelle' => 'Pannes et maintenance',
                'actions' => ['CREATE' => 'Signaler une panne ou planifier', 'VALIDATE' => 'Clore une maintenance'],
                'roles' => [...array_map(fn () => 'CREATE', $tous), 'Responsable RH' => 'CREATE VALIDATE'],
            ],
            'DEMANDES_MATERIEL' => [
                'libelle' => 'Demandes de consommables',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Demander', 'VALIDATE' => 'Servir ou refuser', 'EXPORT' => 'Exporter en Excel'],
                'roles' => [...array_map(fn () => 'READ CREATE', $tous), 'Pharmacien' => 'READ CREATE VALIDATE EXPORT', 'Responsable RH' => 'READ CREATE VALIDATE EXPORT'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'logistique.categories' => ['libelle' => 'Catégories d\'équipement', 'options' => Equipement::CATEGORIES],
            'logistique.statuts' => ['libelle' => 'États d\'un équipement', 'options' => Equipement::STATUTS, 'fixes' => ['En service', 'En panne', 'Réformé']],
        ];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'administration', 'nom' => 'equipment', 'route' => 'equipements.index', 'icone' => 'Wrench', 'ordre' => 375],
            ['section' => 'administration', 'nom' => 'supplies', 'route' => 'demandes-materiel.index', 'icone' => 'Boxes', 'ordre' => 374],
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'equipements', fn () => new StatistiquesEquipements);
        Extensions::ajouter('etiquettes', 'equipement', fn () => [
            'titre' => 'Équipement', 'module' => 'Logistique', 'droit' => 'EQUIPEMENTS:READ', 'largeur' => 50, 'hauteur' => 25,
            'champs' => ['code' => 'Code d\'inventaire', 'nom' => 'Équipement', 'service' => 'Service', 'serie' => 'N° de série'],
            'exemple' => ['code' => 'ECG-1', 'nom' => 'Électrocardiographe', 'service' => 'Cardiologie', 'serie' => 'SN 99812'],
            'elements' => [Etiquette::code('qr', '{code}', 2, 3, 19, 19), Etiquette::texte('{nom}', 23, 3, 25, 8, 8, true), Etiquette::texte('{code}', 23, 12, 25, 4, 9, true), Etiquette::texte("{service}\n{serie}", 23, 16.5, 25, 6.5, 6.5)],
            'donnees' => function (int $id) {
                $e = Equipement::with('service')->findOrFail($id);

                return [['code' => $e->code, 'nom' => $e->nom, 'service' => $e->service?->nom, 'serie' => $e->numero_serie]];
            },
        ]);
    }
}
