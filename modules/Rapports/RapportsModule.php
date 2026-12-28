<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports;

use App\Modules\Module;
use Modules\Facturation\FacturationModule;

class RapportsModule extends Module
{
    public static function description(): string
    {
        return 'Rapport mensuel. Chaque module actif y ajoute ses chiffres.';
    }

    public static function dependances(): array
    {
        return [FacturationModule::class];
    }

    public static function droits(): array
    {
        return [
            'RAPPORTS' => [
                'libelle' => 'Tableaux de bord et statistiques',
                'actions' => ['READ' => 'Ouvrir les rapports', 'ACTIVITY' => 'Voir l\'activité', 'REVENUE' => 'Voir les recettes', 'OCCUPANCY' => 'Voir l\'occupation des lits', 'EXPORT' => 'Exporter'],
                'roles' => ['SuperAdmin' => 'READ ACTIVITY REVENUE OCCUPANCY', 'Directeur médical' => 'READ ACTIVITY REVENUE OCCUPANCY EXPORT', 'Médecin' => 'READ ACTIVITY OCCUPANCY', 'Comptable' => 'READ REVENUE EXPORT', 'Responsable RH' => 'READ OCCUPANCY'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'administration', 'nom' => 'reports', 'route' => 'rapports.index', 'icone' => 'ChartColumn', 'couleur' => 'text-amber-500', 'ordre' => 310,
        ]];
    }
}
