<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Enums\Level;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\SaleCalculator;
use Carbon\CarbonImmutable;
use RuntimeException;

// Mencatat transaksi penjualan kronologis beserta pengurangan stok dan buku besar poin belanja member.
class DemoSaleRecorder
{
    /** @var array<string, int> */
    private array $dailySeq = [];

    public function __construct(private readonly SaleCalculator $calculator)
    {
    }

    /** @param list<array{product: Product, variant: ?ProductVariant, qty: int}> $cart */
    public function recordSale(
        User $cashier,
        Shift $shift,
        ?Member $member,
        array $cart,
        PaymentMethod $method,
        CarbonImmutable $moment,
    ): Transaction {
        $this->decrementCartStock($cart);
        $priced = $this->calculator->calculateTotal($cart);
        $pay = $this->resolvePayment($method, $priced['total']);
        $tx = $this->insertTransaction($cashier, $shift, $member, $method, $priced['total'], $pay, $moment);
        $this->insertItems($tx, $priced['lines'], $moment);
        if ($member !== null) {
            $this->applyMemberLoyalty($tx, $member, $moment);
        }

        return $tx;
    }

    /** @param list<array{product: Product, variant: ?ProductVariant, qty: int}> $cart */
    private function decrementCartStock(array $cart): void
    {
        foreach ($cart as $line) {
            $holder = $line['variant'] ?? $line['product'];
            if ($holder->stock < $line['qty']) {
                throw new RuntimeException('Simulasi mencoba menjual melebihi sisa stok.');
            }
            $holder->stock -= $line['qty'];
            $holder->save();
        }
    }

    /** @return array{amount_paid: int, change_amount: int} */
    private function resolvePayment(PaymentMethod $method, int $total): array
    {
        if ($method === PaymentMethod::Qris) {
            return $this->calculator->settlePayment(PaymentMethod::Qris, $total, null);
        }
        $step = mt_rand(0, 1) === 0 ? 5_000 : 10_000;
        $rounded = (int) (ceil($total / $step) * $step);
        if ($rounded === $total && mt_rand(0, 2) === 0) {
            $rounded += $step;
        }

        return $this->calculator->settlePayment(PaymentMethod::Tunai, $total, $rounded);
    }

    /** @param array{amount_paid: int, change_amount: int} $pay */
    private function insertTransaction(
        User $cashier,
        Shift $shift,
        ?Member $member,
        PaymentMethod $method,
        int $total,
        array $pay,
        CarbonImmutable $at,
    ): Transaction {
        $dayKey = $at->format('Ymd');
        $seq = $this->dailySeq[$dayKey] = ($this->dailySeq[$dayKey] ?? 0) + 1;
        $tx = new Transaction();
        $tx->forceFill([
            'code' => sprintf('TRX-%s-%04d', $dayKey, $seq), 'user_id' => $cashier->id,
            'shift_id' => $shift->id, 'member_id' => $member?->id,
            'subtotal' => $total, 'total' => $total, 'payment_method' => $method,
            'amount_paid' => $pay['amount_paid'], 'change_amount' => $pay['change_amount'],
            'points_earned' => 0, 'status' => TransactionStatus::Lunas,
            'created_at' => $at, 'updated_at' => $at,
        ])->save();

        return $tx;
    }

    /** @param list<array<string, mixed>> $lines */
    private function insertItems(Transaction $tx, array $lines, CarbonImmutable $at): void
    {
        foreach ($lines as $line) {
            $item = new TransactionItem();
            $item->forceFill([
                'transaction_id' => $tx->id, 'product_id' => $line['product']->id,
                'variant_id' => $line['variant']?->id, 'product_name' => $line['product']->name,
                'variant_name' => $line['variant']?->name, 'price' => $line['price'],
                'qty' => $line['qty'], 'subtotal' => $line['subtotal'],
                'created_at' => $at, 'updated_at' => $at,
            ])->save();
        }
    }

    private function applyMemberLoyalty(Transaction $tx, Member $member, CarbonImmutable $moment): void
    {
        // Poin dihitung memakai level SAAT transaksi berlangsung; promosi level berlaku setelahnya (§4.3, §5.1).
        $points = $member->level->calculateEarnedPoints($tx->total);
        $tx->points_earned = $points;
        $tx->save();

        if ($points > 0) {
            $member->points_balance += $points;
            $history = new PointHistory();
            $history->forceFill([
                'member_id' => $member->id,
                'transaction_id' => $tx->id,
                'redemption_id' => null,
                'amount' => $points,
                'description' => "Poin belanja {$tx->code}",
                'created_at' => $moment,
                'updated_at' => $moment,
            ])->save();
        }

        $member->total_transactions += 1;
        $member->level = $member->level->promoteTo(Level::fromTransactions($member->total_transactions));
        $member->updated_at = $moment;
        $member->save();
    }
}
