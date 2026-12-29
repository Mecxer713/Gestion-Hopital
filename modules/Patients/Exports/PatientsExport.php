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
    /** @return array<string, string> titre => champ, aussi utilisés par l'export filtré de la liste */
    public static function colonnes(): array
    {
        return [
            'N° Dossier' => 'num_dossier', 'Nom complet' => 'nom_pat', 'Âge' => 'age_pat', 'Adresse' => 'adresse_pat', 'Téléphone' => 'tel_pat',
            'E-mail' => 'email', 'Type' => 'type_pat', 'Entreprise' => 'entreprise', 'Sexe' => 'sexe', 'Date de naissance' => 'date_naissance',
        ];
    }

    public function collection()
    {
        return Patient::orderBy('id')->get()->map(fn (Patient $p) => array_map(fn (string $champ) => $champ === 'date_naissance' ? $p->date_naissance?->format('d/m/Y') : $p->{$champ}, array_values(self::colonnes())));
    }

    public function headings(): array
    {
        return array_keys(self::colonnes());
    }
}
