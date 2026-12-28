<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Http\Requests;

use App\Support\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Stock\Models\Produit;

class UpdateProduitRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_prod' => ['required', 'string', 'max:255', Tenant::unique('produits', 'id_prod')->ignore($this->route('produit'))],
            'designation_prod' => 'required|string',
            'nature' => ['nullable', Rule::in(Produit::NATURES)],
            'unite_mesure' => 'required|string',
            'prix_unitaire' => 'required|numeric|min:0',
            // Quantité et péremption viennent des lots : elles se corrigent par l'inventaire.
            'nom_fournisseur' => 'required|string',
            'localisation' => 'required|string',
            'seuil_min' => 'required|integer|min:0',
            'seuil_max' => 'required|integer|gte:seuil_min',
        ];
    }
}
