<?php

namespace App\Exports;

use App\Models\Patient;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PatientsExport implements FromCollection, WithHeadings
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Patient::all([
            'numP', 'nom', 'post_nom', 'prenom', 'sexe', 
            'lieu_naissance', 'date_naissance', 'etat_civil', 
            'group_sanguin', 'telephone', 'adresse'
        ]);
    }

    public function headings(): array
    {
        return [
            'N° Patient',
            'Nom',
            'Post-nom',
            'Prénom',
            'Sexe',
            'Lieu de Naissance',
            'Date de Naissance',
            'État Civil',
            'Groupe Sanguin',
            'Téléphone',
            'Adresse'
        ];
    }
}
