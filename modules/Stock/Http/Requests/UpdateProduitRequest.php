<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Http\Requests;

use App\Support\Listes;
use App\Support\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'nature' => ['nullable', Listes::regle('stock.natures', $this->route('produit')->nature)],
            'unite_mesure' => ['required', Listes::regle('stock.unites', $this->route('produit')->unite_mesure)],
            'prix_unitaire' => 'required|numeric|min:0',
            // Quantité et péremption viennent des lots : elles se corrigent par l'inventaire.
            'nom_fournisseur' => 'required|string',
            'localisation' => 'required|string',
            'seuil_min' => 'required|integer|min:0',
            'seuil_max' => 'required|integer|gte:seuil_min',
        ];
    }
}
