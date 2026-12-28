<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Maternite\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Maternite\Models\Accouchement;
use Modules\Maternite\Models\Grossesse;
use Modules\Maternite\Models\NouveauNe;
use Modules\Patients\Models\Patient;

class MaterniteService
{
    public function ouvrir(array $data): Grossesse
    {
        return DB::transaction(function () use ($data) {
            $patiente = Patient::lockForUpdate()->findOrFail($data['patient_id']);
            if ($patiente->sexe !== 'F') {
                throw ValidationException::withMessages(['patient_id' => 'Le dossier choisi n\'est pas celui d\'une femme.']);
            }
            if (Grossesse::where(['patient_id' => $patiente->id, 'statut' => Grossesse::EN_COURS])->exists()) {
                throw ValidationException::withMessages(['patient_id' => 'Cette patiente a déjà une grossesse en cours.']);
            }
            // La date donnée par l'échographie, plus sûre, passe avant le calcul.
            $data['terme_prevu'] ??= Carbon::parse($data['dernieres_regles'])->addDays(Grossesse::JOURS)->toDateString();

            return Grossesse::create($data);
        });
    }

    /** Enregistre l'accouchement et ouvre le dossier de chaque enfant né vivant. */
    public function accoucher(Grossesse $grossesse, array $data, array $enfants): Accouchement
    {
        return DB::transaction(function () use ($grossesse, $data, $enfants) {
            $grossesse = Grossesse::lockForUpdate()->findOrFail($grossesse->id);
            if ($grossesse->statut !== Grossesse::EN_COURS) {
                throw ValidationException::withMessages(['date' => 'Cette grossesse n\'est plus en cours.']);
            }
            $mere = $grossesse->patient;
            $accouchement = Accouchement::create([...$data, 'grossesse_id' => $grossesse->id, 'proprietaite_id' => $grossesse->proprietaite_id]);

            foreach (array_values($enfants) as $i => $enfant) {
                $dossier = $enfant['etat'] !== NouveauNe::VIVANT ? null : Patient::create([
                    'proprietaite_id' => $grossesse->proprietaite_id,
                    'nom_pat' => "Enfant de {$mere->nom_pat}" . (count($enfants) > 1 ? ' (' . ($i + 1) . ')' : ''),
                    'date_naissance' => $accouchement->date->toDateString(), 'sexe' => $enfant['sexe'],
                    'adresse_pat' => $mere->adresse_pat, 'tel_pat' => $mere->tel_pat, 'type_pat' => 'Privé',
                    'contact_urgence_nom' => $mere->nom_pat, 'contact_urgence_tel' => $mere->tel_pat,
                ]);
                $accouchement->enfants()->create([...$enfant, 'rang' => $i + 1, 'patient_id' => $dossier?->id]);
            }
            $grossesse->update(['statut' => Grossesse::ACCOUCHEE]);

            return $accouchement;
        });
    }

    public function indicateurs(Carbon $debut, Carbon $fin): array
    {
        $accouchements = fn () => Accouchement::whereBetween('date', [$debut, $fin]);
        $visites = fn (string $type) => Grossesse::query()->join('suivis_grossesse', 'suivis_grossesse.grossesse_id', '=', 'grossesses.id')
            ->where('type', $type)->whereBetween('date', [$debut->toDateString(), $fin->toDateString()])->count();
        $enfants = fn () => NouveauNe::whereIn('accouchement_id', $accouchements()->select('id'));

        return ['Maternité' => [
            'Grossesses suivies, nouvelles' => Grossesse::whereBetween('created_at', [$debut, $fin])->count(),
            'Visites prénatales' => $visites('Prénatale'),
            'Visites postnatales' => $visites('Postnatale'),
            'Accouchements' => $accouchements()->count(),
            'Césariennes' => $accouchements()->where('mode', Accouchement::CESARIENNE)->count(),
            'Naissances vivantes' => $enfants()->where('etat', NouveauNe::VIVANT)->count(),
            'Mort-nés' => $enfants()->where('etat', '!=', NouveauNe::VIVANT)->count(),
            'Nés vivants de moins de 2 500 g' => $enfants()->where('etat', NouveauNe::VIVANT)->where('poids', '<', 2500)->count(),
            'Décès maternels' => $accouchements()->where('etat_mere', Accouchement::DECEDEE)->count(),
        ]];
    }
}
