<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Imports;

use App\Support\Import;
use Illuminate\Support\Str;
use Modules\Diagnostics\Models\CodeDiagnostic;

/** Codes de diagnostic depuis Excel. Un code déjà présent est mis à jour. */
class CodesImport extends Import
{
    public function nom(): string
    {
        return 'codes de diagnostic';
    }

    public function colonnes(): array
    {
        return ['code' => ['Code', 'A00'], 'libelle' => ['Libellé', 'Choléra'], 'a_declarer:ouinon' => ['À déclarer', 'Oui'], 'actif:ouinon' => ['Proposé', 'Oui']];
    }

    public function preparer(array $ligne): array
    {
        return ['code' => Str::upper((string) $ligne['code'])] + $ligne;
    }

    public function regles(array $ligne): array
    {
        return ['code' => ['required', 'regex:/^[A-Z]\d[0-9A-Z](\.[0-9A-Z]{1,4})?$/'], 'libelle' => 'required|string|max:255', 'a_declarer' => 'nullable|boolean', 'actif' => 'nullable|boolean'];
    }

    public function enregistrer(array $ligne): void
    {
        // Une case vide ne change pas le choix déjà fait par l'hôpital.
        CodeDiagnostic::updateOrCreate(['code' => $ligne['code']], array_filter($ligne, fn ($v) => $v !== null));
    }
}
