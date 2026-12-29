<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Http\Requests;

use App\Modules\Extensions;
use App\Support\ChampsLibres;
use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Patients\Models\Patient;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Espaces, tirets et minuscules ne créent pas deux identifiants différents. */
    protected function prepareForValidation(): void
    {
        if (filled($this->ins)) {
            $this->merge(['ins' => Str::upper(preg_replace('/[\s\-.\/]+/', '', (string) $this->ins))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $regles = self::regles($this->route('patient'));

        // Champs que l'hôpital a ajoutés au dossier.
        $regles += ChampsLibres::regles(self::champs(), 'complement')[0];

        // Un champ médical envoyé par un autre rôle est ignoré, jamais enregistré.
        return $this->user()->can('ANTECEDENTS:UPDATE') ? $regles + self::reglesMedicales() : $regles;
    }

    /** Partie administrative, aussi appliquée à l'import Excel. */
    public static function regles(?Patient $patient = null): array
    {
        return [
            'nom_pat' => 'required|string|max:255',
            'date_naissance' => 'nullable|date|before_or_equal:today|after:1880-01-01',
            'age_pat' => 'required_without:date_naissance|nullable|integer|min:0|max:150',
            'ins' => ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9]+$/', Tenant::unique('patients', 'ins')->withoutTrashed()->ignore($patient)],
            'ins_verifie_le' => 'nullable|date|before_or_equal:today',
            'sexe' => ['nullable', Rule::in(['M', 'F'])],
            'adresse_pat' => 'required|string|max:255',
            'tel_pat' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'contact_urgence_nom' => 'nullable|string|max:255',
            'contact_urgence_tel' => 'nullable|string|max:50',
            'type_pat' => ['required', Rule::in(['Privé', 'Abonné'])],
            // Un patient privé n'est rattaché à aucune entreprise.
            'entreprise_id' => ['exclude_unless:type_pat,Abonné', 'nullable', 'integer', Tenant::exists('entreprises')],
        ];
    }

    public function attributes(): array
    {
        return ChampsLibres::regles(self::champs(), 'complement')[1];
    }

    /** @return array<int, array<string, mixed>> */
    public static function champs(): array
    {
        return array_merge(...array_values(Extensions::appeler('patient.champs')), ...[[]]);
    }

    public static function reglesMedicales(): array
    {
        return [
            'groupe_sanguin' => ['nullable', Rule::in(Patient::GROUPES_SANGUINS)],
            'allergies' => 'nullable|string|max:2000',
            'antecedents' => 'nullable|string|max:5000',
        ];
    }
}
