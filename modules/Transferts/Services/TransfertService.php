<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Transferts\Services;

use App\Models\User;
use App\Modules\Extensions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Patients\Models\Patient;
use Modules\Transferts\Models\Transfert;

class TransfertService
{
    private const IDENTITE = ['nom_pat', 'ins', 'date_naissance', 'date_naissance_estimee', 'age_pat', 'sexe', 'adresse_pat', 'tel_pat', 'email', 'contact_urgence_nom', 'contact_urgence_tel', 'groupe_sanguin', 'allergies', 'antecedents'];

    /** Rubriques que l'envoyeur peut joindre : celles qu'il a lui-même le droit de voir. @return array<string, string> clé => titre */
    public function rubriques(Patient $patient, User $user): array
    {
        return collect(Extensions::appeler('patient.dossier', $patient, $user, 1))->except(['transferts', 'consentements', 'rendezvous'])->sortBy('ordre')->map(fn ($r) => $r['titre'])->all();
    }

    public function envoyer(Patient $patient, array $data, array $rubriques, User $user): Transfert
    {
        $accord = $patient->consent('Partage');
        if ($accord === false) {
            throw ValidationException::withMessages(['patient_id' => 'Le patient a refusé le partage de son dossier.']);
        }
        if ($accord !== true && $data['base_accord'] !== Transfert::VITAL) {
            throw ValidationException::withMessages(['base_accord' => 'Notez d\'abord l\'accord du patient, dans son dossier, rubrique Confidentialité.']);
        }

        $copie = collect(Extensions::appeler('patient.dossier', $patient, $user, null))->only($rubriques)->filter(fn ($r) => count($r['lignes']) > 0)->sortBy('ordre')->map(fn (array $r) => [
            'titre' => $r['titre'],
            'colonnes' => array_values(array_filter($r['colonnes'], fn ($c) => $c['label'] !== '')),
            // Un lien vers une page de cet hôpital n'a pas de sens ailleurs : seul son texte part.
            'lignes' => collect($r['lignes'])->map(fn ($l) => array_map(fn ($v) => is_array($v) && isset($v['url']) ? $v['texte'] : $v, $l))->values()->all(),
        ])->values()->all();

        return Transfert::create([
            ...$data, 'proprietaite_id' => $patient->proprietaite_id, 'patient_id' => $patient->id, 'user_id' => $user->id,
            'base_accord' => $accord === true ? Transfert::ACCORD : Transfert::VITAL,
            'dossier' => ['identite' => [...$patient->makeVisible(Patient::CHAMPS_MEDICAUX)->only(self::IDENTITE), 'date_naissance' => $patient->date_naissance?->toDateString()], 'rubriques' => $copie],
        ]);
    }

    /** Dossiers de l'hôpital qui ressemblent à la personne attendue. */
    public function ressemblants(Transfert $transfert)
    {
        $identite = $transfert->dossier['identite'];

        return Patient::where(fn ($q) => $q
            ->when($identite['ins'], fn ($q, $ins) => $q->orWhere('ins', $ins))
            ->orWhereLike('nom_pat', $identite['nom_pat'])
            ->when($identite['tel_pat'], fn ($q, $tel) => $q->orWhere('tel_pat', $tel)))
            ->limit(10)->get(['id', 'nom_pat', 'num_dossier', 'date_naissance', 'tel_pat', 'ins']);
    }

    /** Rattache le transfert à un dossier existant, ou en ouvre un. */
    public function accepter(Transfert $transfert, ?int $patient, ?string $reponse, User $user): Transfert
    {
        return DB::transaction(function () use ($transfert, $patient, $reponse, $user) {
            $transfert = $this->verrouiller($transfert);
            if (! $patient) {
                $identite = $transfert->dossier['identite'];
                if ($identite['ins'] && Patient::where('ins', $identite['ins'])->exists()) {
                    throw ValidationException::withMessages(['patient_id' => 'Un dossier porte déjà cet identifiant national. Choisissez-le dans la liste.']);
                }
                $patient = Patient::create([
                    ...array_filter($identite, fn ($v) => $v !== null), 'proprietaite_id' => $transfert->destination_id, 'type_pat' => 'Privé',
                    'adresse_pat' => $identite['adresse_pat'] ?: 'Inconnue', 'tel_pat' => $identite['tel_pat'] ?: 'Inconnu',
                ])->id;
            }
            $transfert->update(['statut' => Transfert::ACCEPTE, 'patient_destination_id' => $patient, 'reponse' => $reponse, 'repondu_par_id' => $user->id, 'repondu_le' => now()]);

            return $transfert;
        });
    }

    public function refuser(Transfert $transfert, string $reponse, User $user): void
    {
        DB::transaction(fn () => $this->verrouiller($transfert)->update(['statut' => Transfert::REFUSE, 'reponse' => $reponse, 'repondu_par_id' => $user->id, 'repondu_le' => now()]));
    }

    public function annuler(Transfert $transfert): void
    {
        DB::transaction(fn () => $this->verrouiller($transfert)->update(['statut' => Transfert::ANNULE]));
    }

    private function verrouiller(Transfert $transfert): Transfert
    {
        $transfert = Transfert::lockForUpdate()->findOrFail($transfert->id);
        if ($transfert->statut !== Transfert::ENVOYE) {
            throw ValidationException::withMessages(['transfert' => "Ce transfert est déjà {$transfert->statut}."]);
        }

        return $transfert;
    }
}
