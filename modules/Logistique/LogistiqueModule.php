<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Logistique;

use App\Droits\Droits;
use App\Modules\Module;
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
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => [...array_map(fn () => 'READ', $tous), 'Responsable RH' => 'READ CREATE UPDATE DELETE'],
            ],
            'MAINTENANCES' => [
                'libelle' => 'Pannes et maintenance',
                'actions' => ['CREATE' => 'Signaler une panne ou planifier', 'VALIDATE' => 'Clore une maintenance'],
                'roles' => [...array_map(fn () => 'CREATE', $tous), 'Responsable RH' => 'CREATE VALIDATE'],
            ],
            'DEMANDES_MATERIEL' => [
                'libelle' => 'Demandes de consommables',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Demander', 'VALIDATE' => 'Servir ou refuser'],
                'roles' => [...array_map(fn () => 'READ CREATE', $tous), 'Pharmacien' => 'READ CREATE VALIDATE', 'Responsable RH' => 'READ CREATE VALIDATE'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'administration', 'nom' => 'equipment', 'route' => 'equipements.index', 'icone' => 'Wrench', 'couleur' => 'text-amber-600', 'ordre' => 375],
            ['section' => 'administration', 'nom' => 'supplies', 'route' => 'demandes-materiel.index', 'icone' => 'Boxes', 'couleur' => 'text-lime-600', 'ordre' => 374],
        ];
    }
}
