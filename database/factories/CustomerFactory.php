<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->optional()->email(),
            'address' => fake()->address(),
            'points' => fake()->numberBetween(0, 1000),
            'is_member' => fake()->boolean(70), // 70% chance of being a member
            'member_since' => fake()->optional()->dateTimeBetween('-2 years', 'now'),
            'is_active' => true,
        ];
    }

    public function member(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_member' => true,
            'member_since' => fake()->dateTimeBetween('-2 years', 'now'),
        ]);
    }

    public function regular(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_member' => false,
            'points' => 0,
        ]);
    }
}
