<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH;

use Modules\RH\Models\Conge;
use Modules\RH\Models\Contrat;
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
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['Responsable RH' => 'READ CREATE UPDATE DELETE EXPORT IMPORT'],
            ],
            'CONGES' => [
                'libelle' => 'Congés',
                'actions' => ['READ_OWN' => 'Voir les siens', 'CREATE' => 'Demander', 'READ' => 'Voir ceux de tous', 'VALIDATE' => 'Accorder ou refuser', 'EXPORT' => 'Exporter en Excel'],
                'roles' => [...$tous, 'Directeur médical' => 'READ_OWN CREATE READ VALIDATE EXPORT', 'Responsable RH' => 'READ_OWN CREATE READ VALIDATE EXPORT'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'rh.contrats' => ['libelle' => 'Types de contrat', 'options' => Contrat::TYPES],
            'rh.conges' => ['libelle' => 'Types de congé', 'options' => Conge::TYPES, 'fixes' => [Conge::ANNUEL]],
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
