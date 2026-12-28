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

    public static function menu(): array
    {
        $roles = ['SuperAdmin', 'Admin', 'Médecin', 'Infirmier'];

        return [
            ['section' => 'medical', 'nom' => 'diagnoses', 'route' => 'diagnostics.index', 'icone' => 'Stethoscope', 'couleur' => 'text-indigo-500', 'roles' => $roles, 'ordre' => 115],
            ['section' => 'administration', 'nom' => 'health_report', 'route' => 'diagnostics.rapport', 'icone' => 'Activity', 'couleur' => 'text-rose-500', 'roles' => $roles, 'ordre' => 311],
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('fhir', 'Condition:diagnostic', fn () => new DiagnosticFhir);
        Extensions::ajouter('patient.rattachements', 'diagnostics', fn () => [Diagnostic::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'diagnostics', fn (Patient $p, $user, ?int $limite = 50) => ! $user->estSoignant() ? null : [
            'titre' => 'Diagnostics', 'ordre' => 5,
            'action' => $user->hasRole('Médecin') ? ['texte' => 'Ajouter un diagnostic', 'url' => route('diagnostics.create', ['patient' => $p->id])] : null,
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'code', 'label' => 'Code'], ['key' => 'libelle', 'label' => 'Diagnostic'], ['key' => 'certitude', 'label' => 'Certitude', 'type' => 'statut'], ['key' => 'note', 'label' => 'Note']],
            'lignes' => Diagnostic::with('code')->where('patient_id', $p->id)->latest('date')->latest('id')->limit($limite)->get()->map(fn (Diagnostic $d) => [
                'id' => $d->id, 'date' => $d->date->toDateString(), 'code' => $d->code->code, 'libelle' => $d->code->libelle . ($d->type === 'Associé' ? ' (associé)' : ''),
                'certitude' => $d->certitude, 'note' => $d->note,
            ]),
        ]);
    }
}
