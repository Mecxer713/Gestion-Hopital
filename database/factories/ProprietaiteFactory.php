<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use App\Models\Proprietaite;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProprietaiteFactory extends Factory
{
    protected $model = Proprietaite::class;

    public function definition(): array
    {
        $hopitaux = [
            'Clinique Sainte-Marie',
            'Hôpital Général de Référence',
            'Centre Médical du Peuple',
            'Polyclinique Moderne',
            'Hôpital Saint-Luc',
            'Clinique Mama Mobutu',
            'Centre Hospitalier de Kinshasa',
            'Hôpital Militaire',
            'Clinique Ngaliema',
            'Polyclinique des Médecins Réunis',
        ];

        return [
            'nom_firme'          => $this->faker->unique()->randomElement($hopitaux),
            'dateCreation'       => $this->faker->dateTimeBetween('-10 years', '-1 year'),
            'adresse'            => $this->faker->address(),
            'telephone'          => '+243 ' . $this->faker->numerify('### ### ###'),
            'logo'               => 'default.png',
        ];
    }

    /**
     * State: licensed hospital.
     */
    public function withActiveLicense(): static
    {
        return $this->state(fn () => []);
    }
}
