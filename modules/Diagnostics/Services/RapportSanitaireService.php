<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Services;

use App\Modules\Extensions;
use Illuminate\Support\Carbon;
use Modules\Diagnostics\Models\Diagnostic;

/** Chiffres du mois pour l'autorité sanitaire : cas par maladie, âge et sexe, puis indicateurs des autres modules. */
class RapportSanitaireService
{
    /** Tranche => âge minimum. */
    const TRANCHES = ['Moins de 5 ans' => 0, '5 à 14 ans' => 5, '15 à 49 ans' => 15, '50 ans et plus' => 50];

    public function mois(Carbon $mois): array
    {
        $debut = $mois->copy()->startOfMonth();
        $fin = $mois->copy()->endOfMonth();
        $vide = [];
        foreach (array_keys(self::TRANCHES) as $tranche) {
            $vide[$tranche] = ['M' => 0, 'F' => 0];
        }

        $lignes = [];
        $sansAge = 0;
        $diagnostics = Diagnostic::with(['code:id,code,libelle,a_declarer', 'patient' => fn ($q) => $q->withTrashed()->select('id', 'sexe', 'date_naissance')])
            ->whereBetween('date', [$debut->toDateString(), $fin->toDateString()]);
        foreach ($diagnostics->lazyById(500) as $d) {
            $ligne = &$lignes[$d->code->code];
            $ligne ??= ['code' => $d->code->code, 'libelle' => $d->code->libelle, 'a_declarer' => $d->code->a_declarer, 'cas' => $vide, 'confirmes' => 0, 'total' => 0];
            $ligne['total']++;
            $ligne['confirmes'] += $d->certitude === 'Confirmé' ? 1 : 0;
            if ($d->patient?->date_naissance && isset($vide['Moins de 5 ans'][$d->patient->sexe])) {
                $ligne['cas'][$this->tranche((int) $d->patient->date_naissance->diffInYears($d->date))][$d->patient->sexe]++;
            } else {
                $sansAge++;
            }
            unset($ligne);
        }
        ksort($lignes);

        return [
            'tranches' => array_keys(self::TRANCHES),
            'maladies' => array_values($lignes),
            'sans_age' => $sansAge,
            // Chaque module actif ajoute les siens : titre => [libellé => nombre].
            'indicateurs' => array_merge(...array_values(Extensions::appeler('rapport.sanitaire', $debut, $fin)), ...[[]]),
        ];
    }

    private function tranche(int $age): string
    {
        return array_key_last(array_filter(self::TRANCHES, fn ($minimum) => $age >= $minimum)) ?? 'Moins de 5 ans';
    }
}
