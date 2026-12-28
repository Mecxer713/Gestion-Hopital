<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use App\Models\Chambre;
use App\Models\Fiche;
use App\Models\Hebergement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admissions, transferts et sorties. L'état d'une chambre est déduit du
 * nombre de patients présents par rapport à sa capacité.
 */
class HebergementService
{
    public function admettre(array $data): Hebergement
    {
        return DB::transaction(function () use ($data) {
            $chambre = $this->reserverLit((int) $data['chambre_id']);
            $this->verifierPatientLibre($data['numF']);

            $hebergement = Hebergement::create($this->completer($data, $chambre));
            $this->actualiserEtat($chambre);

            return $hebergement;
        });
    }

    public function modifier(Hebergement $hebergement, array $data): Hebergement
    {
        return DB::transaction(function () use ($hebergement, $data) {
            $ancienneChambre = $hebergement->chambre_id;
            $enCours = $hebergement->dateSortie === null;

            if ($enCours) {
                $this->verifierPatientLibre($data['numF'], $hebergement->id);
            }

            // Un lit n'est requis que si le patient, encore présent, change de chambre.
            $chambre = $enCours && $ancienneChambre !== (int) $data['chambre_id']
                ? $this->reserverLit((int) $data['chambre_id'])
                : Chambre::findOrFail($data['chambre_id']);

            $hebergement->update($this->completer($data, $chambre));

            if ($enCours && $ancienneChambre !== $chambre->id) {
                $this->actualiserEtat($chambre);
                $this->actualiserEtat(Chambre::find($ancienneChambre));
            }

            return $hebergement;
        });
    }

    public function enregistrerSortie(Hebergement $hebergement, string $date): void
    {
        DB::transaction(function () use ($hebergement, $date) {
            $hebergement->update(['dateSortie' => $date]);
            $this->actualiserEtat($hebergement->chambre);
        });
    }

    public function supprimer(Hebergement $hebergement): void
    {
        DB::transaction(function () use ($hebergement) {
            $enCours = $hebergement->dateSortie === null;
            $chambre = $hebergement->chambre;
            $hebergement->delete();

            if ($enCours) {
                $this->actualiserEtat($chambre);
            }
        });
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
        $dejaAdmis = Hebergement::enCours()
            ->where('numF', $numF)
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
        return [
            ...$data,
            'nomComplet'   => Fiche::where('numF', $data['numF'])->firstOrFail()->nomComplet,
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
