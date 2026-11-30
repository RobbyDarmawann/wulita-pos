<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\PointHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PointHistory>
 */
class PointHistoryFactory extends Factory
{
    protected $model = PointHistory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'transaction_id' => null,
            'redemption_id' => null,
            'amount' => fake()->numberBetween(10, 200),
            'description' => 'Poin belanja TRX-' . now()->format('Ymd') . '-' . fake()->numerify('####'),
        ];
    }
}
