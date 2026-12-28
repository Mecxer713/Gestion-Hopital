<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Factories;

use App\Models\User;
use App\Models\Proprietaite;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name'              => $this->faker->name(),
            'email'             => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => static::$password ??= Hash::make('password'),
            'proprietaite_id'   => null,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    /**
     * User belongs to a specific hospital.
     */
    public function forHospital(Proprietaite $hospital): static
    {
        return $this->state(fn () => ['proprietaite_id' => $hospital->id]);
    }

    /**
     * SuperAdmin — no hospital.
     */
    public function superAdmin(): static
    {
        return $this->state(fn () => ['proprietaite_id' => null]);
    }
}
