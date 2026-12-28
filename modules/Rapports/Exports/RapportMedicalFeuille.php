<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports\Exports;

use App\Support\Periode;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class RapportMedicalFeuille extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison, WithTitle
{
    public function __construct(private array $rapport, private Periode $periode, private string $hopital)
    {
        // Texte forcé (pas de formule injectée), mais nombres laissés en nombres.
        $this->setNumericConversion(false);
    }

    /** Excel refuse plus de 31 lettres et certains signes. */
    public function title(): string
    {
        return mb_substr(str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $this->rapport['titre']), 0, 31);
    }

    public function array(): array
    {
        $r = $this->rapport;
        $nom = fn (array $c) => $c['nom'] . ($c['unite'] ? " ({$c['unite']})" : '');
        // [''] laisse une ligne vide ; [] serait ignoré.
        $lignes = [
            [$this->hopital], [$r['titre']], [$this->periode->texte()], [''],
            ['Chiffres clés', 'Période', 'Période précédente'],
            ...array_map(fn (array $c) => [$nom($c), $c['valeur'], $c['avant']], $r['chiffres']),
        ];
        if ($r['etat']) {
            array_push($lignes, [''], ['Aujourd\'hui', 'Nombre'], ...array_map(fn (array $c) => [$nom($c), $c['valeur']], $r['etat']));
        }
        foreach ($r['graphiques'] as $g) {
            array_push($lignes, [''], [$g['titre'] . ($g['unite'] ? " ({$g['unite']})" : ''), ...array_column($g['series'], 'nom')]);
            foreach ($g['etiquettes'] as $i => $etiquette) {
                $lignes[] = [$etiquette, ...array_map(fn (array $s) => $s['valeurs'][$i] ?? null, $g['series'])];
            }
        }
        foreach ($r['tableaux'] as $t) {
            array_push($lignes, [''], [$t['titre']], array_column($t['colonnes'], 'label'));
            foreach ($t['lignes'] as $ligne) {
                $lignes[] = array_map(fn (array $c) => $ligne[$c['key']] ?? null, $t['colonnes']);
            }
        }

        return $lignes;
    }
}
