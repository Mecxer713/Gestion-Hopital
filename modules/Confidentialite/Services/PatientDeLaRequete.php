<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Modules\Patients\Models\Patient;

class PatientDeLaRequete
{
    /** Patient désigné par l'adresse, ou par le formulaire si $formulaire est vrai. */
    public static function trouver(Request $request, bool $formulaire = false): ?Patient
    {
        foreach ($request->route()?->parameters() ?? [] as $parametre) {
            if ($parametre instanceof Patient) {
                return $parametre;
            }
            if ($parametre instanceof Model && $id = $parametre->getAttribute('patient_id') ?? $parametre->getAttribute('numP')) {
                return Patient::withTrashed()->find($id);
            }
        }
        $id = $formulaire ? $request->input('patient_id') ?? $request->input('numP') ?? $request->input('numF') : null;

        return is_numeric($id) ? Patient::find((int) $id) : null;
    }
}
