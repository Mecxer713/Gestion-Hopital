<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Facturation\Models\Facture;
use App\Models\Proprietaite;

class FactureFactory extends Factory
{
    protected $model = Facture::class;

    public function definition(): array
    {
        $statuts = ['En attente', 'Payée', 'Annulée'];
        
        return [
            'num_facture'     => 'FAC-' . $this->faker->unique()->numerify('#####'),
            'date_facture'    => $this->faker->dateTimeBetween('-6 months')->format('Y-m-d'),
            'nom_patient'     => $this->faker->name(),
            'motif'           => $this->faker->sentence(3),
            'montant_total'   => $this->faker->randomFloat(2, 10, 500),
            'statut'          => $this->faker->randomElement($statuts),
            'proprietaite_id' => Proprietaite::factory(),
        ];
    }
}
