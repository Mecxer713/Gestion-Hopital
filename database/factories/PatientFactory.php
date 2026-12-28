<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Patients\Models\Patient;
use App\Models\Proprietaite;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        $types = ['Privé', 'Abonné', 'Indigent'];
        $type = $this->faker->randomElement($types);
        
        return [
            'nom_pat'         => $this->faker->name(),
            'age_pat'         => (string) $this->faker->numberBetween(1, 90),
            'adresse_pat'     => $this->faker->address(),
            'tel_pat'         => $this->faker->phoneNumber(),
            'type_pat'        => $type,
            'entreprise'      => $type === 'Abonné' ? $this->faker->company() : null,
            'proprietaite_id' => Proprietaite::factory(), // Sera surchargé par le seeder
        ];
    }
}
