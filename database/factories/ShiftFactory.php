<?php

namespace Database\Factories;

use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shift>
 */
class ShiftFactory extends Factory
{
    protected $model = Shift::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $openedAt = now()->subHours(3);

        return [
            'user_id' => User::factory()->kasir(),
            'opened_at' => $openedAt,
            'closed_at' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(function (array $attributes): array {
            $opened = $attributes['opened_at'] ?? now()->subHours(4);

            return [
                'opened_at' => $opened,
                'closed_at' => now()->subHour(),
            ];
        });
    }
}
