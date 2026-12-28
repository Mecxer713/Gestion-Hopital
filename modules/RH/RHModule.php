<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH;

use App\Droits\Droits;
use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Administration\AdministrationModule;
use Modules\Agenda\AgendaModule;
use Modules\RH\Services\StatistiquesPersonnel;

class RHModule extends Module
{
    public static function description(): string
    {
        return 'Contrats du personnel et congés. Un congé accordé bloque les rendez-vous et les interventions.';
    }

    public static function dependances(): array
    {
        return [AdministrationModule::class, AgendaModule::class];
    }

    public static function droits(): array
    {
        $tous = array_fill_keys(array_diff(array_keys(Droits::ROLES), ['SuperAdmin']), 'READ_OWN CREATE');

        return [
            'CONTRATS' => [
                'libelle' => 'Contrats du personnel',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['Responsable RH' => 'READ CREATE UPDATE DELETE'],
            ],
            'CONGES' => [
                'libelle' => 'Congés',
                'actions' => ['READ_OWN' => 'Voir les siens', 'CREATE' => 'Demander', 'READ' => 'Voir ceux de tous', 'VALIDATE' => 'Accorder ou refuser'],
                'roles' => [...$tous, 'Directeur médical' => 'READ_OWN CREATE READ VALIDATE', 'Responsable RH' => 'READ_OWN CREATE READ VALIDATE'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'administration', 'nom' => 'leaves', 'route' => 'conges.index', 'icone' => 'Umbrella', 'ordre' => 322],
            ['section' => 'administration', 'nom' => 'contracts', 'route' => 'contrats.index', 'icone' => 'IdCard', 'ordre' => 323],
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'personnel', fn () => new StatistiquesPersonnel);
    }
}
