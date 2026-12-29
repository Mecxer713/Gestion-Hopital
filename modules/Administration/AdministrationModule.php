<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration;

use Modules\Administration\Http\AgentController;
use App\Models\Service;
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
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Responsable RH' => 'READ CREATE UPDATE DELETE EXPORT IMPORT'],
            ],
            'SERVICES' => [
                'libelle' => 'Services de l\'hôpital',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ UPDATE', 'Responsable RH' => 'READ CREATE UPDATE EXPORT IMPORT'],
            ],
            'UTILISATEURS' => [
                'libelle' => 'Comptes utilisateurs',
                'actions' => ['READ' => 'Consulter', 'UPDATE' => 'Attribuer les rôles et les droits', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ UPDATE EXPORT'],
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
            'LISTES' => [
                'libelle' => 'Listes de choix des formulaires',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Ajouter une option', 'UPDATE' => 'Masquer et ranger', 'DELETE' => 'Supprimer une option ajoutée', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['SuperAdmin' => 'READ CREATE UPDATE DELETE EXPORT IMPORT', 'Directeur médical' => 'READ CREATE UPDATE'],
            ],
            'LICENCE' => [
                'libelle' => 'Licence de l\'hôpital',
                'actions' => ['READ' => 'Consulter', 'UPDATE' => 'Activer une licence'],
                'roles' => ['SuperAdmin' => 'READ UPDATE'],
            ],
            'AUDIT' => [
                'libelle' => 'Journal d\'audit',
                'actions' => ['READ' => 'Consulter', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ EXPORT', 'Directeur médical' => 'READ'],
            ],
            'HOPITAUX' => [
                'libelle' => 'Hôpitaux de la plateforme', 'plateforme' => true,
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ CREATE UPDATE DELETE EXPORT'],
            ],
            'LICENCES' => [
                'libelle' => 'Licences de la plateforme', 'plateforme' => true,
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ CREATE UPDATE DELETE EXPORT'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'administration.services' => ['libelle' => 'Types de service', 'options' => Service::TYPES, 'fixes' => ['Clinique', 'Urgences']],
            'administration.agents' => ['libelle' => 'Métiers du personnel', 'options' => AgentController::CATEGORIES, 'fixes' => ['Médecin', 'Infirmier', 'Réceptionniste', 'Comptable', 'Pharmacien', 'Technicien de laboratoire', 'Radiologue', 'Responsable RH'], 'aide' => 'Un métier livré avec le logiciel donne aussi le rôle du même nom.'],
            'administration.etats_civils' => ['libelle' => 'États civils', 'options' => ['Célibataire', 'Marié(e)', 'Divorcé(e)', 'Veuf/Veuve'], 'fixes' => ['Célibataire']],
        ];
    }

    public static function menu(): array
    {
        $systeme = fn (string $nom, string $route, string $icone, int $ordre) => [
            'section' => 'system', 'nom' => $nom, 'route' => $route, 'icone' => $icone, 'ordre' => $ordre,
        ];

        return [
            ['section' => 'administration', 'nom' => 'staff', 'route' => 'agents.index', 'icone' => 'UserCog', 'ordre' => 320],
            $systeme('settings', 'settings.index', 'Settings', 400),
            $systeme('choices', 'listes.index', 'ListChecks', 400),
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
