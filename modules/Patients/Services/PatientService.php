<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Services;

use App\Modules\Extensions;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Patients\Models\Patient;

class PatientService
{
    /**
     * Groupes de dossiers qui semblent décrire la même personne : même nom (dans
     * n'importe quel ordre, sans accents) et même téléphone ou âge proche.
     *
     * @return Collection<int, Collection<int, Patient>>
     */
    public function doublons(): Collection
    {
        return Patient::orderBy('id')
            ->get(['id', 'num_dossier', 'nom_pat', 'ins', 'tel_pat', 'date_naissance', 'date_naissance_estimee', 'age_pat', 'created_at'])
            ->groupBy(fn (Patient $p) => $this->cleNom($p->nom_pat))
            ->filter(fn (Collection $groupe, string $cle) => $cle !== '' && $groupe->count() > 1)
            ->map(function (Collection $groupe) {
                return $groupe->filter(fn (Patient $p) => $groupe->contains(fn (Patient $autre) => $autre->id !== $p->id && $this->ressemble($p, $autre)))->values();
            })
            ->filter(fn (Collection $groupe) => $groupe->count() > 1)
            ->values();
    }

    /** Verse le dossier en double dans le dossier conservé, puis l'archive. */
    public function fusionner(Patient $garde, Patient $doublon): void
    {
        if ($garde->is($doublon) || $garde->proprietaite_id !== $doublon->proprietaite_id) {
            throw ValidationException::withMessages(['doublon_id' => 'Choisissez deux dossiers différents du même hôpital.']);
        }
        foreach (Extensions::appeler('patient.fusion.refus', $garde, $doublon) as $refus) {
            throw ValidationException::withMessages(['doublon_id' => $refus]);
        }

        DB::transaction(function () use ($garde, $doublon) {
            // Chaque module dit quelles lignes suivent le patient : [modèle, clé étrangère].
            foreach (Extensions::appeler('patient.rattachements') as [$modele, $cle]) {
                $requete = in_array(SoftDeletes::class, class_uses_recursive($modele), true) ? $modele::withTrashed() : $modele::query();
                $requete->where($cle, $doublon->id)->update([$cle => $garde->id]);
            }

            foreach (['email', 'ins', 'sexe', 'groupe_sanguin', 'contact_urgence_nom', 'contact_urgence_tel', 'entreprise', 'entreprise_id'] as $champ) {
                if (blank($garde->{$champ}) && filled($doublon->{$champ})) {
                    $garde->{$champ} = $doublon->{$champ};
                }
            }
            if ($garde->date_naissance_estimee && $doublon->date_naissance && ! $doublon->date_naissance_estimee) {
                $garde->date_naissance = $doublon->date_naissance;
            }
            // Une allergie notée dans un seul des dossiers ne doit jamais se perdre.
            foreach (['allergies', 'antecedents'] as $champ) {
                $garde->{$champ} = collect([$garde->{$champ}, $doublon->{$champ}])->filter()->unique()->join("\n") ?: null;
            }
            if ($doublon->ins === $garde->ins) {
                $garde->ins_verifie_le ??= $doublon->ins_verifie_le;
            }
            $doublon->update(['ins' => null]); // libère l'identifiant avant de le donner au dossier conservé
            $garde->save();

            $doublon->update(['fusionne_vers_id' => $garde->id]);
            $doublon->delete();
        });
    }

    /** Documents anciens qui ne portent qu'un nom : [modèle, colonne du numéro, du nom, de la date]. */
    public function documentsSansPatient(int $limite = 100): Collection
    {
        return collect(Extensions::appeler('patient.documents'))
            ->flatMap(fn (array $document, string $type) => $document[0]::whereNull('patient_id')->latest()->take($limite)->get()
                ->map(fn ($d) => ['type' => $type, 'id' => $d->id, 'numero' => $d->{$document[1]}, 'nom' => $d->{$document[2]}, 'date' => $d->{$document[3]}])->all())
            ->sortBy('nom')->values();
    }

    public function relier(string $type, int $id, Patient $patient): void
    {
        $modele = Extensions::appeler('patient.documents')[$type][0];
        $modele::whereNull('patient_id')->findOrFail($id)->update(['patient_id' => $patient->id]);
    }

    private function ressemble(Patient $a, Patient $b): bool
    {
        if ($a->ins && $a->ins === $b->ins) {
            return true;
        }
        $telA = $this->chiffres($a->tel_pat);
        if ($telA !== '' && $telA === $this->chiffres($b->tel_pat)) {
            return true;
        }
        if (! $a->date_naissance || ! $b->date_naissance) {
            return false;
        }
        if (! $a->date_naissance_estimee && ! $b->date_naissance_estimee) {
            return $a->date_naissance->isSameDay($b->date_naissance);
        }

        return abs($a->date_naissance->diffInDays($b->date_naissance)) <= 400;
    }

    private function cleNom(string $nom): string
    {
        return collect(preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($nom)), -1, PREG_SPLIT_NO_EMPTY))->sort()->join(' ');
    }

    /** Neuf derniers chiffres : « +243 81... » et « 081... » sont le même numéro. */
    private function chiffres(?string $telephone): string
    {
        return substr(preg_replace('/\D/', '', (string) $telephone), -9);
    }
}
