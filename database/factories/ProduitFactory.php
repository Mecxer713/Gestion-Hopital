<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Stock\Models\Produit;
use App\Models\Proprietaite;

class ProduitFactory extends Factory
{
    protected $model = Produit::class;

    public function definition(): array
    {
        return [
            'id_prod'          => 'MED-' . $this->faker->unique()->numerify('####'),
            'designation_prod' => $this->faker->word() . ' ' . $this->faker->randomElement(['500mg', '1000mg', 'Sirop', 'Pommade']),
            'unite_mesure'     => $this->faker->randomElement(['Boîte', 'Flacon', 'Plaquette', 'Tube']),
            'prix_unitaire'    => (string)$this->faker->randomFloat(2, 1, 50),
            'quantite'         => (string)$this->faker->numberBetween(0, 500),
            'date_expiration'  => $this->faker->dateTimeBetween('+1 month', '+3 years')->format('Y-m-d'),
            'nom_fournisseur'  => $this->faker->company(),
            'localisation'     => 'Rayon ' . $this->faker->randomLetter() . ' Etagère ' . $this->faker->numberBetween(1, 5),
            'seuil_min'        => (string)$this->faker->numberBetween(10, 50),
            'seuil_max'        => (string)$this->faker->numberBetween(100, 1000),
            'proprietaite_id'  => Proprietaite::factory(),
        ];
    }
}
