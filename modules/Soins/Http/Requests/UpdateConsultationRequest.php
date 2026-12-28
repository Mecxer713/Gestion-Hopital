<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Http\Requests;

use App\Support\Tenant;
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
            'dateCreation' => 'required|date',
            'nomComplet' => 'required|string',
            'age' => 'required|integer|min:0|max:150',
            'adresse' => 'required|string',
            'poids' => 'required|numeric|min:0|max:500',
            'temperature' => 'required|numeric|min:20|max:50',
            'taille' => 'required|numeric|min:0|max:300',
            'observation' => 'required|string|max:10000',
            'dateProchaine' => 'required|date',
            'numP' => ['required', 'integer', Tenant::exists('patients')],
        ];
    }
}
