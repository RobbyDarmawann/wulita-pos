<?php

namespace Database\Factories;

use App\Enums\Level;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    protected $model = Member::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '0812' . fake()->unique()->numerify('########'),
            'password' => 'member123',
            'level' => Level::Bronze,
            'points_balance' => 0,
            'total_transactions' => 0,
            'member_code' => 'WLT-' . strtoupper(fake()->unique()->bothify('??####')),
        ];
    }

    public function bronze(int $transactions = 0, int $points = 0): static
    {
        return $this->state(fn () => [
            'level' => Level::Bronze,
            'total_transactions' => $transactions,
            'points_balance' => $points,
        ]);
    }

    public function silver(int $transactions = 15, int $points = 0): static
    {
        return $this->state(fn () => [
            'level' => Level::Silver,
            'total_transactions' => $transactions,
            'points_balance' => $points,
        ]);
    }

    public function gold(int $transactions = 35, int $points = 0): static
    {
        return $this->state(fn () => [
            'level' => Level::Gold,
            'total_transactions' => $transactions,
            'points_balance' => $points,
        ]);
    }
}
