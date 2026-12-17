<?php

namespace Database\Factories;

use App\Models\ShipperCompany;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShipperCompany>
 */
class ShipperCompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'is_active' => true,
            'name' => fake()->unique()->company().' Shipping',
            'tax_number' => null,
            'head_office_region_id' => null,
            'head_office_address' => null,
            'email' => fake()->companyEmail(),
            'phone' => null,
        ];
    }

    /**
     * Indicate that the company no longer takes new agents.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
