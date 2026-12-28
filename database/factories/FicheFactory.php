<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Soins\Models\Fiche;
use App\Models\Proprietaite;

class FicheFactory extends Factory
{
    protected $model = Fiche::class;

    public function definition(): array
    {
        return [
            'numF'            => 'F-' . $this->faker->unique()->numerify('####'),
            'dateCreation'    => $this->faker->date(),
            'nomComplet'      => $this->faker->name(),
            'age'             => $this->faker->numberBetween(1, 90),
            'adresse'         => $this->faker->address(),
            'poids'           => $this->faker->randomFloat(2, 10, 100),
            'temperature'     => $this->faker->randomFloat(1, 36, 40),
            'taille'          => $this->faker->randomFloat(2, 0.5, 2.0),
            'numP'            => $this->faker->numberBetween(1, 100), // Sera écrasé par le seeder
            'proprietaite_id' => Proprietaite::factory(),
            'etat'            => $this->faker->boolean(),
        ];
    }
}
