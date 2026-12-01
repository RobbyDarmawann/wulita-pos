<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Member;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\CarbonImmutable;

// Mengisi transaksi historis bulan lalu bagi 3 member DemoSeeder agar cocok dengan total_transactions (A2).
class DemoMemberHistorySeeder
{
    private const string TIMEZONE = 'Asia/Makassar';

    public function seed(): void
    {
        $cashier = User::query()->where('username', 'kasir1')->firstOrFail();
        $products = Product::query()->get()->keyBy('slug');
        // Ditempatkan >= 8 hari sebelum awal bulan berjalan agar metrik hari ini/bulan ini/7 hari tetap murni.
        $windowEnd = CarbonImmutable::now(self::TIMEZONE)->startOfMonth()->subDays(8)->setTime(16, 0);
        $shift = $this->upsertHistoricalShift($cashier, $windowEnd->subDays(36));

        $seq = 1;
        foreach ($this->memberPlans() as $phone => $specs) {
            $member = Member::query()->where('phone', $phone)->firstOrFail();
            $totalSpecs = count($specs);
            foreach ($specs as $idx => [$slug, $qty, $pointsEarned]) {
                $txAt = $windowEnd->subDays($totalSpecs - $idx)->addMinutes(($seq % 7) * 12);
                $this->upsertTransaction($cashier, $shift, $member, $products[$slug], $qty, $pointsEarned, $txAt, $seq);
                $seq++;
            }
        }
    }

    private function upsertHistoricalShift(User $cashier, CarbonImmutable $openedAt): Shift
    {
        $startAt = $openedAt->setTime(9, 0);
        $endAt = $openedAt->setTime(17, 0);
        $shift = Shift::query()->firstOrNew(['user_id' => $cashier->id, 'opened_at' => $startAt]);
        $shift->forceFill(['closed_at' => $endAt])->save();
        $shift->timestamps = false;
        $shift->forceFill(['created_at' => $startAt, 'updated_at' => $endAt])->save();

        return $shift;
    }

    private function upsertTransaction(
        User $cashier,
        Shift $shift,
        Member $member,
        Product $product,
        int $qty,
        int $pointsEarned,
        CarbonImmutable $txAt,
        int $seq,
    ): void {
        $code = 'TRX-' . $txAt->format('Ymd') . '-H' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        $unitPrice = $product->finalPrice();
        $total = $unitPrice * $qty;
        $isCash = $seq % 2 === 1;
        $paid = $isCash ? (int) (ceil($total / 50_000) * 50_000) : $total;

        $tx = Transaction::query()->firstOrNew(['code' => $code]);
        $tx->timestamps = false;
        $tx->forceFill([
            'user_id' => $cashier->id, 'shift_id' => $shift->id, 'member_id' => $member->id,
            'subtotal' => $total, 'total' => $total,
            'payment_method' => $isCash ? PaymentMethod::Tunai : PaymentMethod::Qris,
            'amount_paid' => $paid, 'change_amount' => $paid - $total,
            'points_earned' => $pointsEarned, 'status' => TransactionStatus::Lunas,
            'created_at' => $txAt, 'updated_at' => $txAt,
        ])->save();

        $this->upsertItem($tx, $product, $qty, $unitPrice, $txAt);
    }

    private function upsertItem(
        Transaction $tx,
        Product $product,
        int $qty,
        int $unitPrice,
        CarbonImmutable $txAt,
    ): void {
        $item = TransactionItem::query()->firstOrNew(['transaction_id' => $tx->id, 'product_id' => $product->id]);
        $item->timestamps = false;
        $item->forceFill([
            'variant_id' => null, 'product_name' => $product->name, 'variant_name' => null,
            'price' => $unitPrice, 'qty' => $qty, 'subtotal' => $unitPrice * $qty,
            'created_at' => $txAt, 'updated_at' => $txAt,
        ])->save();
    }

    /** @return array<string, list<array{0: string, 1: int, 2: int}>> */
    private function memberPlans(): array
    {
        return [
            // Ayu Hulontalo (Bronze): 3 transaksi -> 40 + 40 + 40 = 120 poin.
            '081200000001' => [
                ['bros-kayu-hitam-sulam-karawo', 1, 40],
                ['gantungan-kunci-miniatur-bele', 2, 40],
                ['bros-kayu-hitam-sulam-karawo', 1, 40],
            ],
            // Ilham Monoarfa (Silver): 15 transaksi (11 Bronze x1 + 4 Silver x1,5) = 480 poin.
            '081200000002' => array_merge(
                array_fill(0, 9, ['gantungan-kunci-miniatur-bele', 1, 20]),
                array_fill(0, 2, ['tatakan-piring-lontar-set', 1, 45]),
                array_fill(0, 3, ['bros-kayu-hitam-sulam-karawo', 1, 60]),
                [['gantungan-kunci-miniatur-bele', 1, 30]],
            ),
            // Dewi Katili (Gold): 35 transaksi (11 Bronze x1 + 20 Silver x1,5 + 4 Gold x2) = 1.500 poin.
            '081200000003' => array_merge(
                array_fill(0, 11, ['gantungan-kunci-miniatur-bele', 1, 20]),
                array_fill(0, 16, ['gantungan-kunci-miniatur-bele', 1, 30]),
                array_fill(0, 4, ['pouch-rajut-motif-pinang', 1, 75]),
                array_fill(0, 2, ['topi-rajut-katun-tropis', 1, 150]),
                array_fill(0, 2, ['pouch-rajut-motif-pinang', 1, 100]),
            ),
        ];
    }
}
