<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Groupe;

use App\Modules\Module;

class GroupeModule extends Module
{
    public static function description(): string
    {
        return 'Groupes d\'hôpitaux et tableau de bord commun, limité à des totaux.';
    }

    public static function droits(): array
    {
        return [
            'GROUPES' => [
                'libelle' => 'Groupes d\'hôpitaux', 'plateforme' => true,
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ CREATE UPDATE DELETE'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'administration', 'nom' => 'group', 'route' => 'groupe.tableau', 'icone' => 'Network', 'couleur' => 'text-amber-500', 'si' => fn ($user) => $user->groupe_id !== null, 'ordre' => 312],
            ['section' => 'system', 'nom' => 'groups', 'route' => 'platform.groupes.index', 'icone' => 'Network', 'couleur' => 'text-primary-500', 'ordre' => 402],
        ];
    }
}
