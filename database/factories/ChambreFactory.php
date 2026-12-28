<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Hospitalisation\Models\Chambre;
use App\Models\Proprietaite;

class ChambreFactory extends Factory
{
    protected $model = Chambre::class;

    public function definition(): array
    {
        return [
            'localisation'    => 'Bâtiment ' . $this->faker->randomLetter() . ', Etage ' . $this->faker->numberBetween(1, 4),
            'numero'          => $this->faker->unique()->numberBetween(100, 999),
            'capacite'        => $this->faker->numberBetween(1, 4),
            'etat'            => $this->faker->boolean(80), // 80% true (disponible)
            'proprietaite_id' => Proprietaite::factory(),
        ];
    }
}
