<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use App\Modules\Extensions;
use Modules\Facturation\Models\Couverture;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;

/** Qui paie quoi : programmes de gratuité d'abord, puis chaque couverture du patient dans l'ordre. */
class PayeurService
{
    /** @return array<int, array{entreprise_id: int, nom: string, taux: float, num_affilie: ?string}> */
    public function pour(Patient $patient): array
    {
        $payeurs = Couverture::with('entreprise')->where('patient_id', $patient->id)->valides()->orderBy('ordre')->orderBy('id')->get();
        // Une couverture refusée par un autre module (droits fermés) masque aussi l'entreprise du dossier.
        $refusees = $payeurs->filter(fn (Couverture $c) => in_array(true, Extensions::appeler('couverture.refusee', $c), true))->pluck('entreprise_id');
        $payeurs = $payeurs->whereNotIn('entreprise_id', $refusees)->values()
            ->map(fn (Couverture $c) => ['entreprise' => $c->entreprise, 'taux' => $c->taux ?? $c->entreprise->taux_prise_en_charge, 'num_affilie' => $c->num_affilie]);

        // L'entreprise du dossier passe en premier, sauf si une couverture la décrit déjà.
        if ($patient->societe && ! $refusees->contains($patient->entreprise_id) && ! $payeurs->contains(fn ($p) => $p['entreprise']->id === $patient->entreprise_id)) {
            $payeurs->prepend(['entreprise' => $patient->societe, 'taux' => $patient->societe->taux_prise_en_charge, 'num_affilie' => null]);
        }

        return $payeurs->filter(fn ($p) => $p['entreprise']->actif && ! $p['entreprise']->trashed() && $p['taux'] > 0)
            ->map(fn ($p) => ['entreprise_id' => $p['entreprise']->id, 'nom' => $p['entreprise']->nom_entrep, 'taux' => (float) $p['taux'], 'num_affilie' => $p['num_affilie']])
            ->values()->all();
    }

    /**
     * Répartit le total sans jamais dépasser ce qui reste à couvrir.
     *
     * @param  array<int, array{total: float, programme_id?: ?int}>  $lignes
     * @return array<int, array{entreprise_id: int, num_affilie: ?string, taux: ?float, montant: float}>
     */
    public function repartir(array $lignes, array $payeurs): array
    {
        $programmes = collect($lignes)->filter(fn ($l) => ! empty($l['programme_id']))->groupBy('programme_id')->map->sum('total');
        $actifs = Entreprise::where('actif', true)->whereIn('id', $programmes->keys())->pluck('id');
        $parts = $programmes->only($actifs)->map(fn ($total, $id) => ['entreprise_id' => $id, 'num_affilie' => null, 'taux' => null, 'montant' => round($total, 2)])->values()->all();

        $base = round(array_sum(array_column($lignes, 'total')) - array_sum(array_column($parts, 'montant')), 2);
        $reste = $base;
        foreach ($payeurs as $payeur) {
            $montant = min($reste, round($base * $payeur['taux'] / 100, 2));
            if ($montant > 0) {
                $parts[] = ['entreprise_id' => $payeur['entreprise_id'], 'num_affilie' => $payeur['num_affilie'], 'taux' => $payeur['taux'], 'montant' => $montant];
                $reste = round($reste - $montant, 2);
            }
        }

        return $parts;
    }
}
