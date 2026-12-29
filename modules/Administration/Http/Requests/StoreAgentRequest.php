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
use Illuminate\Support\Str;

class StoreAgentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** PostgreSQL distingue les majuscules : l'e-mail est toujours comparé en minuscules. */
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower($this->string('email'))]);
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
            'email' => 'required|email|max:255|unique:users,email',
            'telephone' => 'required|string',
            'adresse' => 'required|string',
            'categorie' => ['required', Listes::regle('administration.agents')],
            'qualification' => 'required|string',
            'etatcivil' => ['required', Listes::regle('administration.etats_civils')],
            'nombreEnfant' => 'required|integer|min:0',
        ];
    }
}
