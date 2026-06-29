<?php

namespace App\Http\Requests;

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
            'id_prod' => 'required|string',
            'designation_prod' => 'required|string',
            'unite_mesure' => 'required|string',
            'prix_unitaire' => 'required|string',
            'quantite' => 'required|string',
            'date_expiration' => 'required|string',
            'nom_fournisseur' => 'required|string',
            'localisation' => 'required|string',
            'seuil_min' => 'required|string',
            'seuil_max' => 'required|string',
        ];
    }
}
