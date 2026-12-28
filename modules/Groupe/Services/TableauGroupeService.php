<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Groupe\Services;

use App\Models\Proprietaite;
use App\Modules\Extensions;
use App\Support\Tenant;
use Illuminate\Support\Carbon;
use Modules\Groupe\Models\Groupe;

/** Chiffres de chaque hôpital du groupe, sans aucune donnée de patient. */
class TableauGroupeService
{
    public function mois(Groupe $groupe, Carbon $mois): array
    {
        $debut = $mois->copy()->startOfMonth();
        $fin = $mois->copy()->endOfMonth();

        $hopitaux = $groupe->hopitaux()->get()->map(fn (Proprietaite $h) => Tenant::pour($h->id, fn () => [
            'id' => $h->id,
            'nom' => $h->nom_firme,
            // Les mêmes calculs que le rapport de l'hôpital : les deux pages donnent les mêmes nombres.
            'activite' => array_merge(...array_values(Extensions::appeler('rapport.activite', $debut, $fin)), ...[[]]),
            'recettes' => Extensions::appeler('rapport.recettes', $debut, $fin)['facturation'] ?? ['facture' => [], 'encaisse' => []],
            'occupation' => Extensions::appeler('rapport.occupation', $debut, $fin)['hospitalisation']['taux'] ?? null,
        ]))->all();

        $total = [];
        foreach ($hopitaux as $h) {
            foreach ($h['activite'] as $nom => $nombre) {
                $total[$nom] = ($total[$nom] ?? 0) + $nombre;
            }
        }

        return ['hopitaux' => $hopitaux, 'total' => $total, 'recettes' => ['facture' => $this->sommer($hopitaux, 'facture'), 'encaisse' => $this->sommer($hopitaux, 'encaisse')]];
    }

    /** Une somme par devise, jamais mélangée. */
    private function sommer(array $hopitaux, string $cle): array
    {
        $sommes = [];
        foreach ($hopitaux as $h) {
            foreach ($h['recettes'][$cle] as $devise => $montant) {
                $sommes[$devise] = round(($sommes[$devise] ?? 0) + $montant, 2);
            }
        }
        ksort($sommes);

        return $sommes;
    }
}
