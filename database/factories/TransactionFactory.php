<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        $subtotal = fake()->numberBetween(50000, 500000);
        $discountAmount = fake()->optional(0.3)->numberBetween(0, 50000);
        $taxAmount = fake()->optional(0.1)->numberBetween(0, 10000);
        $totalPrice = $subtotal - $discountAmount + $taxAmount;
        $paidAmount = $totalPrice + fake()->optional(0.2)->numberBetween(0, 50000);

        return [
            'transaction_number' => 'TRX' . now()->format('Ymd') . fake()->unique()->numberBetween(1000, 9999),
            'customer_id' => Customer::factory(),
            'user_id' => User::factory(),
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount ?? 0,
            'tax_amount' => $taxAmount ?? 0,
            'total_price' => $totalPrice,
            'paid_amount' => $paidAmount,
            'change_amount' => $paidAmount - $totalPrice,
            'payment_method' => fake()->randomElement(['cash', 'qris', 'transfer']),
            'status' => fake()->randomElement(['pending', 'completed', 'cancelled', 'refunded']),
            'notes' => fake()->optional()->sentence(),
            'transaction_date' => fake()->dateTimeBetween('-3 months', 'now'),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }

    public function cash(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => 'cash',
        ]);
    }

    public function qris(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => 'qris',
        ]);
    }
}
