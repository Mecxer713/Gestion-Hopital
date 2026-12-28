<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Exports;

use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

class RapportSanitaireExport implements FromArray, ShouldAutoSize, WithStrictNullComparison
{
    public function __construct(private array $rapport, private Carbon $mois, private string $hopital) {}

    public function array(): array
    {
        $entete = ['Code', 'Maladie', 'À déclarer'];
        foreach ($this->rapport['tranches'] as $tranche) {
            array_push($entete, "{$tranche}, M", "{$tranche}, F");
        }

        $lignes = [[$this->hopital], ['Rapport sanitaire', $this->mois->format('m/Y')], [], [...$entete, 'Confirmés', 'Total']];
        foreach ($this->rapport['maladies'] as $m) {
            $cas = [];
            foreach ($m['cas'] as $c) {
                array_push($cas, $c['M'], $c['F']);
            }
            $lignes[] = [$m['code'], $m['libelle'], $m['a_declarer'] ? 'Oui' : 'Non', ...$cas, $m['confirmes'], $m['total']];
        }
        foreach ($this->rapport['indicateurs'] as $titre => $valeurs) {
            array_push($lignes, [], [$titre]);
            foreach ($valeurs as $libelle => $nombre) {
                $lignes[] = [$libelle, $nombre];
            }
        }

        return $lignes;
    }
}
