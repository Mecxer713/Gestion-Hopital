<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Services;

use App\Support\Devise;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Facturation\Models\ComptePatient;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Services\CompteService;
use Modules\Facturation\Services\FacturationService;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Hospitalisation\Models\Hebergement;
use Modules\Hospitalisation\Models\SejourChambre;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Fiche;

class HebergementService
{
    public function __construct(private FacturationService $facturation, private CompteService $comptes) {}

    public function admettre(array $data): Hebergement
    {
        return DB::transaction(function () use ($data) {
            $chambre = $this->reserverLit((int) $data['chambre_id']);
            $this->verifierPatientLibre($data['numF']);

            $hebergement = Hebergement::create($this->completer($data, $chambre));
            $this->occuper($hebergement, $chambre, $data['dateCreation']);
            $this->actualiserEtat($chambre);
            if ($hebergement->patient) {
                $this->comptes->ouvrir($hebergement, $hebergement->patient, ComptePatient::SEJOUR);
            }

            return $hebergement;
        });
    }

    public function modifier(Hebergement $hebergement, array $data): Hebergement
    {
        return DB::transaction(function () use ($hebergement, $data) {
            $this->exigerNonFacture($hebergement);
            $ancienneChambre = $hebergement->chambre_id;
            $enCours = $hebergement->dateSortie === null;

            if ($enCours) {
                $this->verifierPatientLibre($data['numF'], $hebergement->id);
            }

            $change = $ancienneChambre !== (int) $data['chambre_id'];
            // Un lit n'est requis que si le patient, encore présent, change de chambre.
            $chambre = $enCours && $change
                ? $this->reserverLit((int) $data['chambre_id'])
                : Chambre::findOrFail($data['chambre_id']);

            $this->corrigerEntree($hebergement, $data['dateCreation']);
            $hebergement->update($this->completer($data, $chambre));

            if ($change) {
                $this->changerChambre($hebergement, $chambre, $enCours);
            }
            if ($enCours && $change) {
                $this->actualiserEtat($chambre);
                $this->actualiserEtat(Chambre::find($ancienneChambre));
            }

            return $hebergement;
        });
    }

    /** Libère le lit et prépare la facture du séjour. Retourne null si un prix de chambre manque. */
    public function enregistrerSortie(Hebergement $hebergement, string $date, ?string $issue = null): ?Facture
    {
        return DB::transaction(function () use ($hebergement, $date, $issue) {
            $hebergement->update(['dateSortie' => $date, 'issue' => $issue]);
            $hebergement->sejours()->whereNull('au')->update(['au' => $date]);
            $this->actualiserEtat($hebergement->chambre);
            $this->comptes->fermer($hebergement);

            return $this->facturer($hebergement);
        });
    }

    public function facturer(Hebergement $hebergement): ?Facture
    {
        return DB::transaction(function () use ($hebergement) {
            Hebergement::lockForUpdate()->findOrFail($hebergement->id); // un seul clic compte
            $this->exigerNonFacture($hebergement);
            if (! $hebergement->dateSortie) {
                throw ValidationException::withMessages(['hebergement' => 'Enregistrez d\'abord la sortie du patient.']);
            }

            $lignes = $this->journees($hebergement);
            if ($lignes === null) {
                return null;
            }

            // Une seule facture : les nuits, puis les actes, soins et médicaments du séjour.
            $devise = Devise::parDefaut($hebergement->proprietaite);
            $actes = $this->comptes->enAttente($hebergement, $devise);
            $facture = $this->facturation->creer([
                'date_facture' => now()->toDateString(),
                'devise' => $devise,
                'patient_id' => $hebergement->patient_id,
                'nom_patient' => $hebergement->nomComplet,
                'hebergement_id' => $hebergement->id,
            ], [...$lignes, ...$actes->map->ligne()], $hebergement->proprietaite_id);
            $this->comptes->rattacher($actes, $facture);

            return $facture;
        });
    }

    /** Nuits déjà passées d'un séjour en cours, pour le compte du patient. */
    public function provisoire(Hebergement $hebergement): array
    {
        $devise = Devise::parDefaut($hebergement->proprietaite);

        return $hebergement->sejours()->get()->map(fn (SejourChambre $s) => [
            'libelle' => "Séjour, chambre {$s->numero} (journées)", 'prix' => (float) ($s->prix_journalier ?? 0), 'devise' => $devise,
            'quantite' => max(0, (int) Carbon::parse($s->du)->diffInDays(Carbon::parse($s->au ?? now()->toDateString()))),
        ])->all();
    }

    public function supprimer(Hebergement $hebergement): void
    {
        DB::transaction(function () use ($hebergement) {
            $this->exigerNonFacture($hebergement);
            $enCours = $hebergement->dateSortie === null;
            $chambre = $hebergement->chambre;
            $this->comptes->fermer($hebergement);
            $hebergement->delete();

            if ($enCours) {
                $this->actualiserEtat($chambre);
            }
        });
    }

    /**
     * Une ligne par chambre occupée, comptée en nuits. Un séjour sans nuit compte une journée.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function journees(Hebergement $hebergement): ?array
    {
        $sejours = $hebergement->sejours()->get()->map(fn (SejourChambre $s) => (object) [
            'numero' => $s->numero,
            'prix' => $s->prix_journalier ?? Chambre::withTrashed()->whereKey($s->chambre_id)->value('prix_journalier'),
            'nuits' => max(0, (int) Carbon::parse($s->du)->diffInDays(Carbon::parse($s->au ?? $hebergement->dateSortie))),
        ]);
        if ($sejours->isEmpty()) {
            return null;
        }
        if ($sejours->sum('nuits') === 0) {
            $sejours->last()->nuits = 1;
        }

        $sejours = $sejours->filter(fn ($s) => $s->nuits > 0);
        if ($sejours->contains(fn ($s) => (float) $s->prix <= 0)) {
            return null;
        }

        return $sejours->map(fn ($s) => [
            'categorie' => 'Hospitalisation',
            'libelle' => "Séjour, chambre {$s->numero} (journées)",
            'quantite' => $s->nuits,
            'prix_unitaire' => $s->prix,
        ])->values()->all();
    }

    private function occuper(Hebergement $hebergement, Chambre $chambre, string $du, ?string $au = null): void
    {
        $hebergement->sejours()->create([
            'chambre_id' => $chambre->id,
            'numero' => (string) $chambre->numero,
            'prix_journalier' => $chambre->prix_journalier,
            'du' => $du,
            'au' => $au,
        ]);
    }

    private function changerChambre(Hebergement $hebergement, Chambre $chambre, bool $enCours): void
    {
        $dernier = $hebergement->sejours()->reorder()->latest('id')->first();
        $aujourdhui = now()->toDateString();

        if ($enCours && $dernier && $dernier->du < $aujourdhui) {
            $dernier->update(['au' => $aujourdhui]);
            $this->occuper($hebergement, $chambre, $aujourdhui);

            return;
        }

        // Même jour, ou correction après la sortie : on remplace la dernière chambre.
        $du = $dernier?->du ?? $hebergement->dateCreation;
        $dernier?->delete();
        $this->occuper($hebergement, $chambre, $du, $hebergement->dateSortie);
    }

    private function corrigerEntree(Hebergement $hebergement, string $date): void
    {
        $premier = $hebergement->sejours()->first();
        if (! $premier || $premier->du === $date) {
            return;
        }
        if ($premier->au && $date > $premier->au) {
            throw ValidationException::withMessages(['dateCreation' => 'La date d\'entrée est postérieure au premier transfert ou à la sortie.']);
        }
        $premier->update(['du' => $date]);
    }

    private function exigerNonFacture(Hebergement $hebergement): void
    {
        if ($facture = $hebergement->factureActive()) {
            throw ValidationException::withMessages(['hebergement' => "Ce séjour est déjà facturé ({$facture->num_facture}). Annulez d'abord la facture."]);
        }
    }

    private function reserverLit(int $chambreId): Chambre
    {
        // Verrou : deux admissions simultanées ne peuvent pas prendre le même lit.
        $chambre = Chambre::lockForUpdate()->findOrFail($chambreId);

        if ($chambre->etat || $this->occupants($chambre) >= $chambre->capacite) {
            throw ValidationException::withMessages([
                'chambre_id' => "La chambre {$chambre->numero} n'a plus de lit disponible.",
            ]);
        }

        return $chambre;
    }

    private function verifierPatientLibre(string $numF, ?int $sauf = null): void
    {
        // Un patient peut avoir plusieurs fiches : on compare aussi son dossier.
        $patient = Patient::whereKey(Fiche::where('numF', $numF)->value('numP'))->value('id');

        $dejaAdmis = Hebergement::enCours()
            ->where(fn ($q) => $q->where('numF', $numF)->when($patient, fn ($q) => $q->orWhere('patient_id', $patient)))
            ->when($sauf, fn ($q) => $q->whereKeyNot($sauf))
            ->exists();

        if ($dejaAdmis) {
            throw ValidationException::withMessages([
                'numF' => 'Ce patient est déjà hospitalisé.',
            ]);
        }
    }

    private function completer(array $data, Chambre $chambre): array
    {
        $fiche = Fiche::where('numF', $data['numF'])->firstOrFail();

        return [
            ...$data,
            'patient_id'   => Patient::whereKey($fiche->numP)->value('id'),
            'nomComplet'   => $fiche->nomComplet,
            'chambre_id'   => $chambre->id,
            'numero'       => (string) $chambre->numero,
            'localisation' => $chambre->localisation,
        ];
    }

    private function occupants(Chambre $chambre): int
    {
        return Hebergement::enCours()->where('chambre_id', $chambre->id)->count();
    }

    private function actualiserEtat(?Chambre $chambre): void
    {
        $chambre?->update(['etat' => $this->occupants($chambre) >= $chambre->capacite]);
    }
}
