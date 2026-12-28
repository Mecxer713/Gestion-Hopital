<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Soins\Models\Ordonnance;
use App\Models\Proprietaite;

class OrdonnanceFactory extends Factory
{
    protected $model = Ordonnance::class;

    public function definition(): array
    {
        return [
            'num_ordonnance'  => 'ORD-' . $this->faker->unique()->numerify('#####'),
            'nom_malade'      => $this->faker->name(),
            'age'             => $this->faker->numberBetween(1, 90),
            'sexe'            => $this->faker->randomElement(['M', 'F']),
            'poids'           => $this->faker->numberBetween(10, 100),
            'datedes'         => $this->faker->date(),
            'nom_medecin'     => 'Dr. ' . $this->faker->lastName(),
            'medicaments'     => $this->faker->words(3, true),
            'prix_tot'        => (string)$this->faker->randomFloat(2, 10, 150),
            'proprietaite_id' => Proprietaite::factory(),
        ];
    }
}
