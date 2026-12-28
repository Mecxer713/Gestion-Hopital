<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Administration\Models\Agent;

class AdministrationModule extends Module
{
    public static function description(): string
    {
        return 'Agents, utilisateurs, paramètres, hôpitaux, licences et journal d\'audit.';
    }

    public static function obligatoire(): bool
    {
        return true;
    }

    public static function droits(): array
    {
        return [
            'AGENTS' => [
                'libelle' => 'Agents',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ', 'Responsable RH' => 'READ CREATE UPDATE DELETE'],
            ],
            'SERVICES' => [
                'libelle' => 'Services de l\'hôpital',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ UPDATE', 'Responsable RH' => 'READ CREATE UPDATE'],
            ],
            'UTILISATEURS' => [
                'libelle' => 'Comptes utilisateurs',
                'actions' => ['READ' => 'Consulter', 'UPDATE' => 'Attribuer les rôles et les droits'],
                'roles' => ['SuperAdmin' => 'READ UPDATE'],
            ],
            'ROLES' => [
                'libelle' => 'Rôles et droits',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ CREATE UPDATE DELETE'],
            ],
            'PARAMETRES' => [
                'libelle' => 'Paramètres de l\'hôpital',
                'actions' => ['READ' => 'Consulter', 'UPDATE' => 'Modifier'],
                'roles' => ['SuperAdmin' => 'READ UPDATE'],
            ],
            'LICENCE' => [
                'libelle' => 'Licence de l\'hôpital',
                'actions' => ['READ' => 'Consulter', 'UPDATE' => 'Activer une licence'],
                'roles' => ['SuperAdmin' => 'READ UPDATE'],
            ],
            'AUDIT' => [
                'libelle' => 'Journal d\'audit',
                'actions' => ['READ' => 'Consulter'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ'],
            ],
            'HOPITAUX' => [
                'libelle' => 'Hôpitaux de la plateforme', 'plateforme' => true,
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ CREATE UPDATE DELETE'],
            ],
            'LICENCES' => [
                'libelle' => 'Licences de la plateforme', 'plateforme' => true,
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ CREATE UPDATE DELETE'],
            ],
        ];
    }

    public static function menu(): array
    {
        $systeme = fn (string $nom, string $route, string $icone, int $ordre) => [
            'section' => 'system', 'nom' => $nom, 'route' => $route, 'icone' => $icone, 'couleur' => 'text-primary-500', 'ordre' => $ordre,
        ];

        return [
            ['section' => 'administration', 'nom' => 'staff', 'route' => 'agents.index', 'icone' => 'UserCog', 'couleur' => 'text-orange-500', 'ordre' => 320],
            $systeme('settings', 'settings.index', 'Settings', 400),
            $systeme('hospitals', 'platform.hospitals.index', 'Building2', 401),
            $systeme('licenses_admin', 'platform.licenses.index', 'KeyRound', 402),
            $systeme('subscription', 'license.index', 'KeyRound', 403),
            $systeme('users', 'platform.users.index', 'UserCheck', 404),
            $systeme('roles', 'roles.index', 'KeyRound', 404),
            $systeme('services', 'services.index', 'Network', 404),
            $systeme('audit', 'audit-logs.index', 'ShieldCheck', 405),
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('recherche', 'agents', fn (string $terme, $user) => ! $user->can('AGENTS:READ') ? null
            : Agent::where(fn ($q) => $q->whereLike('noms', "%{$terme}%")->orWhereLike('telephone', "%{$terme}%"))->take(5)->get()->map(fn ($a) => [
                'id' => $a->id, 'type' => 'Agent', 'title' => $a->noms, 'subtitle' => "Catégorie: {$a->categorie}", 'url' => route('agents.edit', $a),
            ])->all());
    }
}
