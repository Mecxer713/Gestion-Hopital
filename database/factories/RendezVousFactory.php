<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Proprietaite;
use Modules\Agenda\Models\RendezVous;

class RendezVousFactory extends Factory
{
    protected $model = RendezVous::class;

    public function definition(): array
    {
        $start = $this->faker->dateTimeBetween('-1 month', '+2 months');
        $end = clone $start;
        $end->modify('+' . $this->faker->randomElement([15, 30, 45, 60]) . ' minutes');

        return [
            'patient_id'        => 1, // Sera écrasé par le seeder
            'medecin_id'        => 1, // Sera écrasé par le seeder
            'date_heure'        => $start,
            'date_heure_fin'    => $end,
            'motif'             => $this->faker->sentence(4),
            'type_consultation' => $this->faker->randomElement(['Consultation Générale', 'Suivi', 'Urgence', 'Contrôle']),
            'salle'             => 'Salle ' . $this->faker->numberBetween(1, 10),
            'notes'             => $this->faker->optional(0.5)->sentence(),
            'statut'            => $this->faker->randomElement(RendezVous::STATUTS),
            'proprietaite_id'   => Proprietaite::factory(),
        ];
    }
}
