<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Http\Requests;

use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Facturation\Models\Tarif;
use Modules\Facturation\Services\FacturationService;

class FactureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(FacturationService $facturation): array
    {
        return [
            'date_facture' => 'required|date|before_or_equal:today',
            'patient_id' => ['nullable', 'integer', Tenant::exists('patients')],
            'nom_patient' => 'required_without:patient_id|nullable|string|max:255',
            'devise' => ['required', Rule::in($facturation->devisesAutorisees(Tenant::current()))],
            'convention' => 'boolean',
            'lignes' => 'required|array|min:1|max:100',
            'lignes.*.tarif_id' => ['nullable', 'integer', Tenant::exists('tarifs')],
            'lignes.*.categorie' => ['required_without:lignes.*.tarif_id', 'nullable', Rule::in(Tarif::CATEGORIES)],
            'lignes.*.libelle' => 'required_without:lignes.*.tarif_id|nullable|string|max:255',
            'lignes.*.quantite' => 'required|numeric|min:0.01|max:99999',
            'lignes.*.prix_unitaire' => 'required_without:lignes.*.tarif_id|nullable|numeric|min:0|max:99999999',
        ];
    }

    public function attributes(): array
    {
        return [
            'lignes.*.libelle' => 'désignation',
            'lignes.*.quantite' => 'quantité',
            'lignes.*.prix_unitaire' => 'prix unitaire',
            'lignes.*.categorie' => 'catégorie',
        ];
    }
}
