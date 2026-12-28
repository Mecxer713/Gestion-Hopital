<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Admissions\Services;

use App\Modules\Extensions;
use App\Notifications\Avis;
use App\Support\Numero;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Admissions\Models\Visite;
use Modules\Facturation\Models\ComptePatient;
use Modules\Facturation\Services\CompteService;
use Modules\Patients\Models\Patient;

class AdmissionService
{
    public function __construct(private CompteService $comptes) {}

    /** Ouvre la visite et son compte, puis place le patient dans la file de son service. */
    public function admettre(Patient $patient, array $data): Visite
    {
        $visite = $this->ouvrir($patient, $data);
        Extensions::appeler('visite.ouverte', $patient, $visite->type, $visite->motif);

        return $visite;
    }

    /** Le patient est déjà accueilli ailleurs : sa visite s'ouvre si elle manque, sans nouvelle place dans la file. */
    public function arrivee(Patient $patient, array $data): Visite
    {
        return Visite::enCours()->where('patient_id', $patient->id)->first() ?? $this->ouvrir($patient, $data);
    }

    private function ouvrir(Patient $patient, array $data): Visite
    {
        return DB::transaction(function () use ($patient, $data) {
            Patient::whereKey($patient->id)->lockForUpdate()->first(); // deux guichets, une seule visite
            if ($ouverte = Visite::enCours()->where('patient_id', $patient->id)->first()) {
                throw ValidationException::withMessages(['patient_id' => "Ce patient a déjà une visite en cours ({$ouverte->numero}). Enregistrez d'abord sa sortie."]);
            }
            $visite = Visite::create([
                ...$data, 'patient_id' => $patient->id, 'proprietaite_id' => $patient->proprietaite_id, 'user_id' => auth()->id(), 'arrivee_le' => now(), 'statut' => Visite::EN_COURS,
                'numero' => Numero::suivant($patient->proprietaite_id, 'visite', 'VIS', 'visites', 'numero'),
            ]);
            $this->comptes->ouvrir($visite, $patient, ComptePatient::VISITE);
            if ($visite->medecin_id && $visite->medecin_id !== auth()->id()) {
                Avis::envoyer($visite->medecin, 'Patient arrivé', "Dossier {$patient->num_dossier}, {$visite->type}", route('admissions.show', $visite, false), $visite->type === 'Urgence');
            }

            return $visite;
        });
    }

    public function clore(Visite $visite, string $statut, ?string $issue = null): void
    {
        if ($visite->statut !== Visite::EN_COURS) {
            throw ValidationException::withMessages(['visite' => 'Cette visite est déjà fermée.']);
        }
        DB::transaction(function () use ($visite, $statut, $issue) {
            $visite->update(['statut' => $statut, 'issue' => $issue, 'sortie_le' => now()]);
            $this->comptes->fermer($visite);
        });
    }
}
