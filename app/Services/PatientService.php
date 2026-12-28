<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use App\Models\Facture;
use App\Models\Ordonnance;
use App\Models\Patient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientService
{
    /** Tout ce qui pointe vers un patient : relation => clé étrangère. */
    private const RATTACHEMENTS = [
        'consultations' => 'numP',
        'fiches' => 'numP',
        'ordonnances' => 'patient_id',
        'examens' => 'patient_id',
        'hebergements' => 'patient_id',
        'factures' => 'patient_id',
        'rendezVous' => 'patient_id',
    ];

    /**
     * Groupes de dossiers qui semblent décrire la même personne : même nom (dans
     * n'importe quel ordre, sans accents) et même téléphone ou âge proche.
     *
     * @return Collection<int, Collection<int, Patient>>
     */
    public function doublons(): Collection
    {
        return Patient::orderBy('id')
            ->get(['id', 'num_dossier', 'nom_pat', 'tel_pat', 'date_naissance', 'date_naissance_estimee', 'age_pat', 'created_at'])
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
        if ($garde->hebergements()->enCours()->exists() && $doublon->hebergements()->enCours()->exists()) {
            throw ValidationException::withMessages(['doublon_id' => 'Les deux dossiers ont un séjour en cours. Enregistrez d\'abord une sortie.']);
        }

        DB::transaction(function () use ($garde, $doublon) {
            foreach (self::RATTACHEMENTS as $relation => $cle) {
                $doublon->{$relation}()->withTrashed()->update([$cle => $garde->id]);
            }

            foreach (['email', 'sexe', 'groupe_sanguin', 'contact_urgence_nom', 'contact_urgence_tel', 'entreprise', 'entreprise_id'] as $champ) {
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
            $garde->save();

            $doublon->update(['fusionne_vers_id' => $garde->id]);
            $doublon->delete();
        });
    }

    /** Factures et ordonnances anciennes qui ne portent qu'un nom. */
    public function documentsSansPatient(int $limite = 100): Collection
    {
        $factures = Facture::whereNull('patient_id')->latest()->take($limite)->get()
            ->map(fn (Facture $f) => ['type' => 'facture', 'id' => $f->id, 'numero' => $f->num_facture, 'nom' => $f->nom_patient, 'date' => $f->date_facture]);
        $ordonnances = Ordonnance::whereNull('patient_id')->latest()->take($limite)->get()
            ->map(fn (Ordonnance $o) => ['type' => 'ordonnance', 'id' => $o->id, 'numero' => $o->num_ordonnance, 'nom' => $o->nom_malade, 'date' => $o->datedes]);

        return $factures->toBase()->concat($ordonnances)->sortBy('nom')->values();
    }

    private function ressemble(Patient $a, Patient $b): bool
    {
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
