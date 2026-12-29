<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Modules\Facturation\Models\Facture;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class FacturesExport extends StringValueBinder implements FromCollection, WithCustomValueBinder, WithHeadings
{
    public function __construct()
    {
        // Texte forcé (pas de formule injectée), mais montants laissés en nombres.
        $this->setNumericConversion(false);
    }

    /** @return array<string, string|\Closure> titre => champ, aussi utilisés par l'export filtré de la liste */
    public static function colonnes(): array
    {
        return [
            'N° Facture' => 'num_facture', 'Date Facture' => 'date_facture', 'Nom Patient' => 'nom_patient', 'Motif' => 'motif', 'Montant Total' => fn ($f) => (float) $f->montant_total,
            'Part Entreprise' => fn ($f) => (float) $f->part_entreprise, 'Montant Payé' => fn ($f) => (float) $f->montant_paye, 'Solde' => 'solde', 'Devise' => 'devise', 'Statut' => 'statut',
        ];
    }

    public function collection()
    {
        return Facture::all()->map(fn ($f) => array_map(fn ($champ) => $champ instanceof \Closure ? $champ($f) : data_get($f, $champ), array_values(self::colonnes())));
    }

    public function headings(): array
    {
        return array_keys(self::colonnes());
    }
}
