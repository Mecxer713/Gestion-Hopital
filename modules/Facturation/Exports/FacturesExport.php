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

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Facture::all([
            'num_facture', 'date_facture', 'nom_patient',
            'motif', 'montant_total', 'part_entreprise', 'montant_paye', 'devise', 'statut',
        ])->map(fn ($f) => [
            $f->num_facture, $f->date_facture, $f->nom_patient,
            $f->motif, (float) $f->montant_total, (float) $f->part_entreprise, (float) $f->montant_paye, $f->solde, $f->devise, $f->statut,
        ]);
    }

    public function headings(): array
    {
        return [
            'N° Facture',
            'Date Facture',
            'Nom Patient',
            'Motif',
            'Montant Total',
            'Part Entreprise',
            'Montant Payé',
            'Solde',
            'Devise',
            'Statut'
        ];
    }
}
