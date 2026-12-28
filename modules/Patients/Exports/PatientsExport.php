<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Modules\Patients\Models\Patient;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

// StringValueBinder : conserve le « + » des téléphones et empêche qu'un nom
// commençant par « = » soit exécuté comme une formule Excel.
class PatientsExport extends StringValueBinder implements FromCollection, WithCustomValueBinder, WithHeadings
{
    public function collection()
    {
        return Patient::orderBy('id')->get()->map(fn (Patient $p) => [
            $p->num_dossier, $p->nom_pat, $p->age_pat, $p->adresse_pat, $p->tel_pat, $p->email, $p->type_pat, $p->entreprise,
        ]);
    }

    public function headings(): array
    {
        return ['N° Dossier', 'Nom complet', 'Âge', 'Adresse', 'Téléphone', 'E-mail', 'Type', 'Entreprise'];
    }
}
