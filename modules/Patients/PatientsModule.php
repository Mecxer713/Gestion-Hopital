<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Patients\Fhir\PatientFhir;
use Modules\Patients\Models\Patient;

class PatientsModule extends Module
{
    public static function description(): string
    {
        return 'Dossier unique du patient, recherche, doublons et entreprises de rattachement.';
    }

    public static function obligatoire(): bool
    {
        return true;
    }

    public static function menu(): array
    {
        return [[
            'section' => 'medical', 'nom' => 'patients', 'route' => 'patients.index', 'icone' => 'Users', 'couleur' => 'text-emerald-500',
            'roles' => ['SuperAdmin', 'Admin', 'Médecin', 'Infirmier', 'Réceptionniste', 'Comptable'], 'ordre' => 100,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('fhir', 'Patient:dossier', fn () => new PatientFhir);

        Extensions::ajouter('licence.patients', 'patients', fn (int $hopital) => Patient::where('proprietaite_id', $hopital)->count());

        Extensions::ajouter('tableau', 'patients', fn (array $mois) => [
            'stats' => ['patients' => Patient::count()],
            'recent_patients' => Patient::latest()->take(5)->get(),
            'chart_data' => ['patients' => Patient::where('created_at', '>=', $mois[0] . '-01')->get(['id', 'created_at'])
                ->countBy(fn (Patient $p) => $p->created_at->format('Y-m'))->all()],
        ]);

        Extensions::ajouter('recherche', 'patients', fn (string $terme, $user) => ! $user->hasAnyRole(self::menu()[0]['roles']) ? null
            : Patient::where(fn ($q) => $q->whereLike('nom_pat', "%{$terme}%")->orWhereLike('tel_pat', "%{$terme}%")->orWhereLike('num_dossier', "%{$terme}%"))->take(5)->get()->map(fn (Patient $p) => [
                'id' => $p->id, 'type' => 'Patient', 'title' => $p->nom_pat,
                'subtitle' => "{$p->num_dossier} · {$p->tel_pat}", 'url' => route('patients.show', $p),
            ])->all());

        Extensions::ajouter('rapport.activite', 'patients', fn ($debut, $fin) => ['Nouveaux patients' => Patient::whereBetween('created_at', [$debut, $fin])->count()]);
    }
}
