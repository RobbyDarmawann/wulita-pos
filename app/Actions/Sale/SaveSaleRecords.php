<?php

declare(strict_types=1);

namespace App\Actions\Sale;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Member;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;

// Menyimpan baris header Transaction dan snapshot TransactionItem di dalam transaksi checkout.
class SaveSaleRecords
{
    public function __construct(
        private readonly GenerateTransactionCode $generateCode,
    ) {
    }

    /**
     * @param  array{amount_paid: int, change_amount: int}  $payment
     * @param  list<array<string, mixed>>  $lines
     */
    public function execute(
        User $cashier,
        Shift $shift,
        ?Member $member,
        PaymentMethod $method,
        int $total,
        array $payment,
        array $lines,
    ): Transaction {
        $tx = $this->createHeader($cashier, $shift, $member, $method, $total, $payment);
        $this->createItems($tx, $lines);

        return $tx;
    }

    /** @param array{amount_paid: int, change_amount: int} $payment */
    private function createHeader(
        User $cashier,
        Shift $shift,
        ?Member $member,
        PaymentMethod $method,
        int $total,
        array $payment,
    ): Transaction {
        $tx = new Transaction();
        $tx->code = $this->generateCode->execute(now());
        $tx->user_id = $cashier->id;
        $tx->shift_id = $shift->id;
        $tx->member_id = $member?->id;
        $tx->subtotal = $total;
        $tx->total = $total;
        $tx->payment_method = $method;
        $tx->amount_paid = $payment['amount_paid'];
        $tx->change_amount = $payment['change_amount'];
        $tx->points_earned = 0;
        $tx->status = TransactionStatus::Lunas;
        $tx->save();

        return $tx;
    }

    /** @param list<array<string, mixed>> $lines */
    private function createItems(Transaction $transaction, array $lines): void
    {
        foreach ($lines as $line) {
            $item = new TransactionItem();
            $item->transaction_id = $transaction->id;
            $item->product_id = $line['product']->id;
            $item->variant_id = $line['variant']?->id;
            $item->product_name = $line['product']->name;
            $item->variant_name = $line['variant']?->name;
            $item->price = $line['price'];
            $item->qty = $line['qty'];
            $item->subtotal = $line['subtotal'];
            $item->save();
        }
    }
}
