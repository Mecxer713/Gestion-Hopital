<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePatientRequest extends FormRequest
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
            'nom_pat' => 'required|string|max:255',
            'age_pat' => 'required|integer|min:0|max:150',
            'adresse_pat' => 'required|string|max:255',
            'tel_pat' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'type_pat' => 'required|string|max:255',
            'entreprise' => 'nullable|string|max:255',
        ];
    }
}
