<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Soins\Models\Consultation;
use App\Models\Proprietaite;

class ConsultationFactory extends Factory
{
    protected $model = Consultation::class;

    public function definition(): array
    {
        return [
            'numF'            => 'F-' . $this->faker->numerify('####'),
            'dateCreation'    => $this->faker->date(),
            'nomComplet'      => $this->faker->name(),
            'age'             => $this->faker->numberBetween(1, 90),
            'adresse'         => $this->faker->address(),
            'poids'           => (string)$this->faker->randomFloat(2, 10, 100),
            'temperature'     => (string)$this->faker->randomFloat(1, 36, 40),
            'taille'          => $this->faker->randomFloat(2, 0.5, 2.0),
            'observation'     => $this->faker->text(200),
            'dateProchaine'   => $this->faker->dateTimeBetween('now', '+2 months')->format('Y-m-d H:i:s'),
            'numP'            => $this->faker->numberBetween(1, 100), // Sera écrasé par le seeder
            'proprietaite_id' => Proprietaite::factory(),
        ];
    }
}
