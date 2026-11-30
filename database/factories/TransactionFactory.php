<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->numberBetween(10, 500) * 1000;

        return [
            'code' => 'TRX-' . now()->format('Ymd') . '-' . fake()->unique()->numerify('####'),
            'user_id' => User::factory()->kasir(),
            'shift_id' => null,
            'member_id' => null,
            'subtotal' => $total,
            'total' => $total,
            'payment_method' => PaymentMethod::Qris,
            'amount_paid' => $total,
            'change_amount' => 0,
            'points_earned' => 0,
            'status' => TransactionStatus::Lunas,
        ];
    }
}
