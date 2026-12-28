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
    private const ADMINS = ['SuperAdmin', 'Admin'];

    public static function description(): string
    {
        return 'Agents, utilisateurs, paramètres, hôpitaux, licences et journal d\'audit.';
    }

    public static function obligatoire(): bool
    {
        return true;
    }

    public static function menu(): array
    {
        $systeme = fn (string $nom, string $route, string $icone, array $roles, int $ordre) => [
            'section' => 'system', 'nom' => $nom, 'route' => $route, 'icone' => $icone, 'couleur' => 'text-primary-500', 'roles' => $roles, 'ordre' => $ordre,
        ];

        return [
            ['section' => 'administration', 'nom' => 'staff', 'route' => 'agents.index', 'icone' => 'UserCog', 'couleur' => 'text-orange-500', 'roles' => self::ADMINS, 'ordre' => 320],
            $systeme('settings', 'settings.index', 'Settings', self::ADMINS, 400),
            $systeme('hospitals', 'platform.hospitals.index', 'Building2', ['SuperAdmin'], 401),
            $systeme('licenses_admin', 'platform.licenses.index', 'KeyRound', ['SuperAdmin'], 402),
            $systeme('subscription', 'license.index', 'KeyRound', self::ADMINS, 403),
            $systeme('users', 'platform.users.index', 'UserCheck', self::ADMINS, 404),
            $systeme('audit', 'audit-logs.index', 'ShieldCheck', self::ADMINS, 405),
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('recherche', 'agents', fn (string $terme, $user) => ! $user->hasAnyRole(self::ADMINS) ? null
            : Agent::where(fn ($q) => $q->whereLike('noms', "%{$terme}%")->orWhereLike('telephone', "%{$terme}%"))->take(5)->get()->map(fn ($a) => [
                'id' => $a->id, 'type' => 'Agent', 'title' => $a->noms, 'subtitle' => "Catégorie: {$a->categorie}", 'url' => route('agents.edit', $a),
            ])->all());
    }
}
