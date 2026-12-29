<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Feuille Excel simple : une ligne de titres, puis les données. */
class Feuille extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles
{
    public function __construct(private array $titres, private array $lignes)
    {
        // Texte forcé (pas de formule injectée), mais nombres laissés en nombres.
        $this->setNumericConversion(false);
    }

    public function headings(): array
    {
        return $this->titres;
    }

    public function array(): array
    {
        return $this->lignes;
    }

    public function styles(Worksheet $feuille): array
    {
        $feuille->freezePane('A2');

        return [1 => ['font' => ['bold' => true]]];
    }
}
