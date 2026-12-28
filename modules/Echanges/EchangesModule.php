<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Echanges;

use App\Modules\Module;
use Modules\Patients\PatientsModule;

class EchangesModule extends Module
{
    public static function description(): string
    {
        return 'API FHIR R4 en lecture seule pour les autres logiciels de santé, avec des accès révocables.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'API' => [
                'libelle' => 'Accès à l\'API',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ CREATE DELETE'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'system', 'nom' => 'exchanges', 'route' => 'echanges.index', 'icone' => 'Network', 'couleur' => 'text-primary-500', 'ordre' => 407,
        ]];
    }
}
