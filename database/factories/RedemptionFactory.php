<?php

namespace Database\Factories;

use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\Product;
use App\Models\Redemption;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Redemption>
 */
class RedemptionFactory extends Factory
{
    protected $model = Redemption::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'WLT-' . strtoupper(fake()->unique()->bothify('??####')),
            'member_id' => Member::factory(),
            'product_id' => Product::factory()->redeemable(50),
            'variant_id' => null,
            'points_spent' => 50,
            'user_id' => null,
            'status' => RedemptionStatus::Menunggu,
            'processed_at' => null,
        ];
    }

    public function processed(?User $cashier = null): static
    {
        return $this->state(fn () => [
            'user_id' => $cashier?->id ?? User::factory()->kasir(),
            'status' => RedemptionStatus::Terpakai,
            'processed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => RedemptionStatus::Dibatalkan,
            'processed_at' => null,
        ]);
    }
}
