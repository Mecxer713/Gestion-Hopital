<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Exports;

use App\Models\Patient;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

// StringValueBinder : conserve le « + » des téléphones et empêche qu'un nom
// commençant par « = » soit exécuté comme une formule Excel.
class PatientsExport extends StringValueBinder implements FromCollection, WithCustomValueBinder, WithHeadings
{
    public function collection()
    {
        return Patient::all([
            'id', 'nom_pat', 'age_pat', 'adresse_pat', 'tel_pat', 'email', 'type_pat', 'entreprise',
        ]);
    }

    public function headings(): array
    {
        return ['N° Patient', 'Nom complet', 'Âge', 'Adresse', 'Téléphone', 'E-mail', 'Type', 'Entreprise'];
    }
}
