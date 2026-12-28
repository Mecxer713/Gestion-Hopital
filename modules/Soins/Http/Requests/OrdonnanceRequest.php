<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Http\Requests;

use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;

class OrdonnanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', Tenant::exists('patients')],
            'poids' => 'nullable|numeric|min:0.2|max:500',
            'datedes' => 'required|date|before_or_equal:today',
            'nom_medecin' => 'required|string|max:255',
            'allergie_confirmee' => 'boolean',
            'valider' => 'boolean',
            'lignes' => 'required|array|min:1|max:50',
            'lignes.*.produit_id' => ['nullable', 'integer', Tenant::exists('produits')],
            'lignes.*.medicament' => 'required_without:lignes.*.produit_id|nullable|string|max:255',
            'lignes.*.dose' => 'required|string|max:255',
            'lignes.*.frequence' => 'required|string|max:255',
            'lignes.*.duree' => 'nullable|string|max:255',
            'lignes.*.quantite' => 'required|integer|min:1|max:9999',
            'lignes.*.instructions' => 'nullable|string|max:1000',
        ];
    }

    public function attributes(): array
    {
        return [
            'lignes.*.medicament' => 'médicament', 'lignes.*.dose' => 'dose', 'lignes.*.frequence' => 'fréquence',
            'lignes.*.duree' => 'durée', 'lignes.*.quantite' => 'quantité',
        ];
    }
}
