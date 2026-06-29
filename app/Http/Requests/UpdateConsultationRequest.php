<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateConsultationRequest extends FormRequest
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
            'numF' => 'required|string',
            'dateCreation' => 'required|string',
            'nomComplet' => 'required|string',
            'age' => 'required|string',
            'adresse' => 'required|string',
            'poids' => 'required|string',
            'temperature' => 'required|string',
            'taille' => 'required|string',
            'observation' => 'required|string',
            'dateProchaine' => 'required|string',
            'numP' => 'required|string',
        ];
    }
}
