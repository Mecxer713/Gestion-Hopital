<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression;

use App\Droits\Droits;
use App\Modules\Module;

class ImpressionModule extends Module
{
    public static function description(): string
    {
        return 'Étiquettes dessinées par chaque hôpital, imprimantes par poste, par module ou par document, journal des impressions.';
    }

    public static function droits(): array
    {
        $tous = array_map(fn () => 'PRINT', array_diff_key(Droits::ROLES, ['SuperAdmin' => 1, 'Admin' => 1]));

        return [
            'ETIQUETTES' => [
                'libelle' => 'Étiquettes',
                'actions' => ['PRINT' => 'Imprimer et choisir son poste', 'READ' => 'Consulter les modèles', 'CREATE' => 'Créer un modèle', 'UPDATE' => 'Modifier un modèle', 'DELETE' => 'Supprimer un modèle'],
                'roles' => $tous,
            ],
            'IMPRIMANTES' => [
                'libelle' => 'Imprimantes et postes de travail',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier et affecter', 'DELETE' => 'Supprimer'],
                'roles' => [],
            ],
        ];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'administration', 'nom' => 'labels', 'route' => 'etiquettes.index', 'icone' => 'Tag', 'couleur' => 'text-orange-500', 'ordre' => 391],
            ['section' => 'administration', 'nom' => 'printers', 'route' => 'imprimantes.index', 'icone' => 'Printer', 'couleur' => 'text-secondary-500', 'ordre' => 392],
            ['section' => 'system', 'nom' => 'workstation', 'route' => 'postes.choisir', 'icone' => 'Printer', 'couleur' => 'text-secondary-500', 'ordre' => 905],
        ];
    }
}
