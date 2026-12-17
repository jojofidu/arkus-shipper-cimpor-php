<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\ShipperAgentProfile;
use App\Models\ShipperCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Users are ACTIVE VIEWERs by default.
 *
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
            'role_id' => fn (): int => Role::for(UserRole::Viewer)->id,
            'auth_provider' => fake()->randomElement(['microsoft', 'google']),
            'auth_provider_identity_id' => fake()->unique()->uuid(),
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'phone' => null,
            'last_login_at' => null,
        ];
    }

    /**
     * Indicate that the user has signed in but has not been approved yet (so has no role).
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Pending,
            'role_id' => null,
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

    /**
     * Indicate that the user is an administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => fn (): int => Role::for(UserRole::Admin)->id,
        ]);
    }

    /**
     * Indicate that the user is a shipper agent of the given company (a new company when none is given).
     */
    public function shipperAgent(?ShipperCompany $company = null): static
    {
        return $this
            ->state(fn (array $attributes) => [
                'role_id' => fn (): int => Role::for(UserRole::ShipperAgent)->id,
            ])
            ->afterCreating(function (User $user) use ($company): void {
                ShipperAgentProfile::query()->create([
                    'user_id' => $user->id,
                    'company_id' => ($company ?? ShipperCompany::factory()->create())->id,
                ]);
            });
    }
}
