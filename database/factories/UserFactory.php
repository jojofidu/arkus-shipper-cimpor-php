<?php

namespace Database\Factories;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => UserStatus::Active,
            'auth_provider' => fake()->randomElement(['microsoft', 'google']),
            'auth_provider_identity_id' => fake()->unique()->uuid(),
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'phone' => null,
            'last_login_at' => null,
        ];
    }

    /**
     * Indicate that the user has signed in but has not been approved yet.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Pending,
        ]);
    }

    /**
     * Indicate that an administrator has blocked the user.
     */
    public function blocked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Blocked,
        ]);
    }
}
