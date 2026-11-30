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
use App\Services\SaleCalculator;
use App\Services\ShiftService;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

// Menyimpan satu penjualan lunas secara atomik: shift & stok terkunci, harga dihitung ulang (K8, K9, K13, K16).
class CheckoutSale
{
    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly DecreaseStock $decreaseStock,
        private readonly GenerateTransactionCode $generateCode,
        private readonly SaleCalculator $calculator,
        private readonly ShiftService $shifts,
    ) {
    }

    /** @param list<array{product_id: int, variant_id: ?int, qty: int}> $items */
    public function execute(
        User $cashier,
        array $items,
        PaymentMethod $method,
        ?int $amountPaid,
        ?Member $member,
        string $checkoutToken,
    ): Transaction {
        $merged = $this->calculator->mergeCartItems($items);

        if ($merged === []) {
            throw new DomainException('Keranjang masih kosong. Pilih produk terlebih dahulu.');
        }

        // Token sekali pakai mencegah kiriman ulang/klik ganda memproses keranjang yang sama (K13).
        $tokenKey = 'checkout-token:' . $checkoutToken;

        if (! Cache::add($tokenKey, $cashier->id, now()->addHours(12))) {
            throw new DomainException('Transaksi ini sudah diproses. Periksa menu Riwayat sebelum mengulang.');
        }

        try {
            return $this->persistWithRetry($cashier, $merged, $method, $amountPaid, $member);
        } catch (Throwable $exception) {
            Cache::forget($tokenKey);

            throw $exception;
        }
    }

    /** @param array<string, array{product_id: int, variant_id: ?int, qty: int}> $items */
    private function persistWithRetry(
        User $cashier,
        array $items,
        PaymentMethod $method,
        ?int $amountPaid,
        ?Member $member,
    ): Transaction {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(
                    fn (): Transaction => $this->persist($cashier, $items, $method, $amountPaid, $member),
                    self::MAX_ATTEMPTS,
                );
            } catch (UniqueConstraintViolationException) {
                if ($attempt >= self::MAX_ATTEMPTS) {
                    throw new DomainException('Nomor transaksi bentrok. Tekan Bayar sekali lagi.');
                }
            }
        }
    }

    /** @param array<string, array{product_id: int, variant_id: ?int, qty: int}> $items */
    private function persist(
        User $cashier,
        array $items,
        PaymentMethod $method,
        ?int $amountPaid,
        ?Member $member,
    ): Transaction {
        $shift = $this->shifts->lockActiveShift($cashier);
        $priced = $this->calculator->calculateTotal($this->decreaseStock->execute($items));
        $payment = $this->calculator->settlePayment($method, $priced['total'], $amountPaid);

        $transaction = $this->storeHeader($cashier, $shift, $member, $method, $priced['total'], $payment);
        $this->storeItems($transaction, $priced['lines']);

        return $transaction;
    }

    /** @param array{amount_paid: int, change_amount: int} $payment */
    private function storeHeader(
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
        // Poin dihitung di Prompt 5; sesi ini sengaja 0.
        $tx->points_earned = 0;
        $tx->status = TransactionStatus::Lunas;
        $tx->save();

        return $tx;
    }

    /** @param list<array<string, mixed>> $lines */
    private function storeItems(Transaction $transaction, array $lines): void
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
