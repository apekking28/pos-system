<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $buyPrice = fake()->numberBetween(10000, 500000);
        $profitMargin = fake()->numberBetween(20, 70); // 20-70% profit margin
        $sellPrice = $buyPrice + ($buyPrice * $profitMargin / 100);

        return [
            'category_id' => Category::factory(),
            'sku' => null, // Auto-generated
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'buy_price' => $buyPrice,
            'sell_price' => $sellPrice,
            'stock' => fake()->numberBetween(0, 100),
            'min_stock' => fake()->numberBetween(5, 20),
            'barcode' => null, // Auto-generated
            'image' => null,
            'is_active' => true,
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => fake()->numberBetween(0, 5),
            'min_stock' => 10,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
