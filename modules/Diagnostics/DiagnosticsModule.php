<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Diagnostics\Fhir\DiagnosticFhir;
use Modules\Diagnostics\Models\Diagnostic;
use Modules\Diagnostics\Services\StatistiquesMorbidite;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class DiagnosticsModule extends Module
{
    public static function description(): string
    {
        return 'Diagnostics codés d\'après la CIM-10, maladies à déclarer et rapport sanitaire du mois.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'DIAGNOSTICS' => [
                'libelle' => 'Diagnostics codés', 'clinique' => true, 'sauf_admin' => 'CREATE VALIDATE DELETE',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Poser un diagnostic', 'VALIDATE' => 'Confirmer', 'DELETE' => 'Retirer', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ EXPORT', 'Médecin' => 'READ CREATE VALIDATE DELETE', 'Infirmier' => 'READ'],
            ],
            'RAPPORT_SANITAIRE' => [
                'libelle' => 'Rapport pour les autorités sanitaires',
                'actions' => ['READ' => 'Consulter', 'EXPORT' => 'Exporter'],
                'roles' => ['Directeur médical' => 'READ EXPORT', 'Médecin' => 'READ EXPORT', 'Infirmier' => 'READ EXPORT'],
            ],
            'CODES_DIAGNOSTIC' => [
                'libelle' => 'Liste des codes de diagnostic',
                'actions' => ['READ' => 'Consulter', 'UPDATE' => 'Modifier', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['Directeur médical' => 'READ EXPORT'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'diagnostics.types' => ['libelle' => 'Types de diagnostic', 'options' => Diagnostic::TYPES, 'fixes' => ['Principal']],
        ];
    }

    public static function menu(): array
    {

        return [
            ['section' => 'medical', 'nom' => 'diagnoses', 'route' => 'diagnostics.index', 'icone' => 'Stethoscope', 'ordre' => 115],
            ['section' => 'reporting', 'nom' => 'health_report', 'route' => 'diagnostics.rapport', 'icone' => 'Activity', 'ordre' => 311],
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'morbidite', fn () => new StatistiquesMorbidite);
        Extensions::ajouter('fhir', 'Condition:diagnostic', fn () => new DiagnosticFhir);
        Extensions::ajouter('patient.rattachements', 'diagnostics', fn () => [Diagnostic::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'diagnostics', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('DIAGNOSTICS:READ') ? null : [
            'titre' => 'Diagnostics', 'ordre' => 5,
            'action' => ['texte' => 'Ajouter un diagnostic', 'url' => route('diagnostics.create', ['patient' => $p->id])],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'code', 'label' => 'Code'], ['key' => 'libelle', 'label' => 'Diagnostic'], ['key' => 'certitude', 'label' => 'Certitude', 'type' => 'statut'], ['key' => 'note', 'label' => 'Note']],
            'lignes' => Diagnostic::with('code')->where('patient_id', $p->id)->latest('date')->latest('id')->limit($limite)->get()->map(fn (Diagnostic $d) => [
                'id' => $d->id, 'date' => $d->date->toDateString(), 'code' => $d->code->code, 'libelle' => $d->code->libelle . ($d->type === 'Associé' ? ' (associé)' : ''),
                'certitude' => $d->certitude, 'note' => $d->note,
            ]),
        ]);
    }
}
