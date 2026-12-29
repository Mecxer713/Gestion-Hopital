<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\SoinsInfirmiers;

use App\Support\Listes;
use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Constantes;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;
use Modules\Soins\SoinsModule;
use Modules\SoinsInfirmiers\Models\ReleveConstantes;
use Modules\SoinsInfirmiers\Models\SoinPlanifie;
use Modules\SoinsInfirmiers\Services\StatistiquesSoins;

class SoinsInfirmiersModule extends Module
{
    public static function description(): string
    {
        return 'Plan de soins infirmiers, suivi des prescriptions au quotidien et constantes vitales.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class, SoinsModule::class];
    }

    public static function droits(): array
    {
        return [
            // Les constantes gardent le droit CONSTANTES du module Soins.
            'SOINS' => [
                'libelle' => 'Plan de soins infirmiers', 'clinique' => true, 'sauf_admin' => 'EXECUTE',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Planifier', 'EXECUTE' => 'Noter un soin fait ou non fait', 'DELETE' => 'Retirer du plan'],
                'roles' => ['Directeur médical' => 'READ', 'Médecin' => 'READ CREATE DELETE', 'Infirmier' => 'READ CREATE EXECUTE DELETE'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'soins.types' => ['libelle' => 'Types de soin infirmier', 'options' => SoinPlanifie::TYPES],
        ];
    }

    public static function menu(): array
    {
        return [['section' => 'hospitalization', 'nom' => 'nursing', 'route' => 'soins.index', 'icone' => 'HeartPulse', 'ordre' => 202]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'soins', fn () => new StatistiquesSoins);
        Extensions::ajouter('facturation.declencheurs', 'soins', fn () => [
            'soin' => 'Tout soin infirmier', ...collect(Listes::toutes('soins.types'))->mapWithKeys(fn ($t) => ["soin:{$t}" => "Soin infirmier : {$t}"]),
        ]);
        Extensions::ajouter('patient.rattachements', 'soins', fn () => [SoinPlanifie::class, 'patient_id']);
        Extensions::ajouter('patient.rattachements', 'constantes', fn () => [ReleveConstantes::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'soins', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('SOINS:READ') ? null : [
            'titre' => 'Soins infirmiers', 'ordre' => 25, 'action' => ['texte' => 'Plan de soins et constantes', 'url' => route('soins.show', $p), 'entete' => true],
            'colonnes' => [['key' => 'date', 'label' => 'Prévu', 'type' => 'dateHeure'], ['key' => 'type', 'label' => 'Type'], ['key' => 'libelle', 'label' => 'Soin'], ['key' => 'statut', 'label' => 'Statut'], ['key' => 'par', 'label' => 'Par']],
            'lignes' => SoinPlanifie::with('faitPar:id,name')->where('patient_id', $p->id)->latest('prevu_le')->limit($limite)->get()->map(fn (SoinPlanifie $s) => [
                'id' => $s->id, 'date' => $s->prevu_le->format('Y-m-d H:i'), 'type' => $s->type, 'libelle' => $s->libelle, 'statut' => $s->statut.($s->commentaire ? " : {$s->commentaire}" : ''), 'par' => $s->faitPar?->name,
            ]),
        ]);
        Extensions::ajouter('patient.dossier', 'constantes', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('CONSTANTES:READ') ? null : [
            'titre' => 'Constantes', 'ordre' => 24, 'action' => ['texte' => 'Saisir des constantes', 'url' => route('soins.show', $p)],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'dateHeure'], ['key' => 'mesures', 'label' => 'Mesures'], ['key' => 'par', 'label' => 'Par']],
            'lignes' => ReleveConstantes::with('user:id,name')->where('patient_id', $p->id)->latest('pris_le')->limit($limite)->get()->map(fn (ReleveConstantes $r) => [
                'id' => $r->id, 'date' => $r->pris_le->format('Y-m-d H:i'), 'mesures' => Constantes::texte($r->mesures), 'par' => $r->user?->name,
            ]),
        ]);
    }
}
