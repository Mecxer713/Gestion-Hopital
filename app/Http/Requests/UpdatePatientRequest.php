<?php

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
            'age_pat' => 'required|string|max:255',
            'adresse_pat' => 'required|string|max:255',
            'tel_pat' => 'required|string|max:255',
            'type_pat' => 'required|string|max:255',
            'entreprise' => 'nullable|string|max:255',
        ];
    }
}
