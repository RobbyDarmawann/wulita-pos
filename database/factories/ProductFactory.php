<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->optional()->sentence(),
            'price' => fake()->numberBetween(10, 500) * 1000,
            'discount_price' => null,
            'image' => null,
            'stock' => fake()->numberBetween(0, 50),
            'is_redeemable' => false,
            'point_price' => null,
            'min_level' => 'bronze',
        ];
    }

    public function withDiscount(): static
    {
        return $this->state(function (array $attributes) {
            $price = $attributes['price'];

            return ['discount_price' => (int) ($price * 0.8)];
        });
    }

    public function redeemable(int $pointPrice = 50): static
    {
        return $this->state(fn () => [
            'is_redeemable' => true,
            'point_price' => $pointPrice,
            'min_level' => 'bronze',
        ]);
    }
}
