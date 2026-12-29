<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http\Requests;

use App\Support\Listes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAgentRequest extends FormRequest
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
            'dateCreation' => 'required|date',
            'noms' => 'required|string',
            'telephone' => 'required|string',
            'adresse' => 'required|string',
            'categorie' => ['required', Listes::regle('administration.agents', $this->route('agent')->categorie)],
            'qualification' => 'required|string',
            'etatcivil' => ['required', Listes::regle('administration.etats_civils', $this->route('agent')->etatcivil)],
            'nombreEnfant' => 'required|integer|min:0',
        ];
    }
}
