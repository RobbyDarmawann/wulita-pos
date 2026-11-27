<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => fake()->unique()->word(),
            'price' => null,
            'stock' => fake()->numberBetween(0, 20),
        ];
    }

    public function withPrice(int $price = 50000): static
    {
        return $this->state(fn () => ['price' => $price]);
    }
}
