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

    public static function menu(): array
    {
        return [[
            'section' => 'administration', 'nom' => 'reports', 'route' => 'rapports.index', 'icone' => 'ChartColumn', 'couleur' => 'text-amber-500',
            'roles' => ['SuperAdmin', 'Admin', 'Comptable'], 'ordre' => 310,
        ]];
    }
}
