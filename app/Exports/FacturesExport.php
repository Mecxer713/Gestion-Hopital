<?php

namespace App\Exports;

use App\Models\Facture;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class FacturesExport implements FromCollection, WithHeadings
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Facture::all([
            'num_facture', 'date_facture', 'nom_patient', 
            'motif', 'montant_total', 'statut'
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
            'Statut'
        ];
    }
}
