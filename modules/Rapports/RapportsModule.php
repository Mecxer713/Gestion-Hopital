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
        return 'Rapport mensuel et rapports médicaux. Chaque module actif y ajoute ses chiffres.';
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
            // Chaque rapport demande aussi le droit de consulter son module : le laboratoire ne voit que le sien.
            'RAPPORTS_MEDICAUX' => [
                'libelle' => 'Rapports médicaux, sans nom de patient', 'clinique' => true,
                'actions' => ['READ' => 'Ouvrir les rapports', 'STAFF' => 'Voir l\'activité de chaque soignant', 'EXPORT' => 'Exporter en Excel ou en PDF'],
                'roles' => ['Directeur médical' => 'READ STAFF EXPORT', 'Médecin' => 'READ EXPORT', 'Pharmacien' => 'READ EXPORT', 'Technicien de laboratoire' => 'READ EXPORT', 'Radiologue' => 'READ EXPORT', 'Responsable RH' => 'READ EXPORT'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'reporting', 'nom' => 'reports', 'route' => 'rapports.index', 'icone' => 'ChartColumn', 'ordre' => 310],
            ['section' => 'reporting', 'nom' => 'medical_reports', 'route' => 'rapports.medicaux.index', 'icone' => 'ChartPie', 'ordre' => 312],
        ];
    }
}
