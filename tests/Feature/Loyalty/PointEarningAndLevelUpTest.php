<?php

namespace Tests\Feature\Loyalty;

use App\Actions\Sale\CheckoutSale;
use App\Actions\Shift\OpenShift;
use App\Enums\Level;
use App\Enums\PaymentMethod;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PointEarningAndLevelUpTest extends TestCase
{
    use RefreshDatabase;

    public function test_bronze_member_spending_150500_earns_150_points_and_one_ledger_entry(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $member = Member::factory()->bronze(transactions: 0, points: 0)->create();
        $product = Product::factory()->create(['price' => 150500, 'discount_price' => null, 'stock' => 5]);

        $transaction = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Tunai,
            160000,
            $member,
            (string) Str::uuid(),
        );

        $freshMember = $member->fresh();
        $this->assertSame(150, $transaction->points_earned);
        $this->assertSame(150, $freshMember?->points_balance);
        $this->assertSame(1, $freshMember?->total_transactions);
        $this->assertSame(Level::Bronze, $freshMember?->level);

        $this->assertSame(1, PointHistory::query()->count());
        $history = PointHistory::query()->firstOrFail();
        $this->assertSame($member->id, $history->member_id);
        $this->assertSame($transaction->id, $history->transaction_id);
        $this->assertNull($history->redemption_id);
        $this->assertSame(150, $history->amount);
        $this->assertSame("Poin belanja {$transaction->code}", $history->description);
    }

    public function test_eleventh_sale_promotes_to_silver_after_sale_and_twelfth_uses_silver_multiplier(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $member = Member::factory()->bronze(transactions: 10, points: 200)->create();
        $product = Product::factory()->create(['price' => 15000, 'stock' => 10]);

        // Transaksi ke-11: masih memakai pengali Bronze (15 x 1 = 15), lalu naik menjadi Silver.
        $eleventh = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $member,
            (string) Str::uuid(),
        );

        $afterEleventh = $member->fresh();
        $this->assertSame(15, $eleventh->points_earned);
        $this->assertSame(215, $afterEleventh?->points_balance);
        $this->assertSame(11, $afterEleventh?->total_transactions);
        $this->assertSame(Level::Silver, $afterEleventh?->level);

        // Transaksi ke-12: memakai pengali Silver 1,5 dengan pembulatan ke bawah floor(15 x 1,5) = 22.
        $twelfth = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $member,
            (string) Str::uuid(),
        );

        $afterTwelfth = $member->fresh();
        $this->assertSame(22, $twelfth->points_earned);
        $this->assertSame(237, $afterTwelfth?->points_balance);
        $this->assertSame(12, $afterTwelfth?->total_transactions);
        $this->assertSame(Level::Silver, $afterTwelfth?->level);
    }

    public function test_thirty_first_sale_promotes_to_gold_and_level_never_drops(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $member = Member::factory()->silver(transactions: 30, points: 500)->create();
        $product = Product::factory()->create(['price' => 20000, 'stock' => 10]);

        $thirtyFirst = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $member,
            (string) Str::uuid(),
        );

        $this->assertSame(30, $thirtyFirst->points_earned);
        $this->assertSame(Level::Gold, $member->fresh()?->level);

        $thirtySecond = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $member,
            (string) Str::uuid(),
        );

        $this->assertSame(40, $thirtySecond->points_earned);

        // Bila member sudah berlevel Gold pada jumlah transaksi rendah, levelnya tidak boleh turun.
        $manualGold = Member::factory()->gold(transactions: 2, points: 0)->create();
        app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $manualGold,
            (string) Str::uuid(),
        );

        $this->assertSame(Level::Gold, $manualGold->fresh()?->level);
    }

    public function test_sale_without_member_or_below_thousand_rupiah_respects_ledger_rules(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $expensive = Product::factory()->create(['price' => 250000, 'stock' => 5]);
        $cheap = Product::factory()->create(['price' => 500, 'stock' => 5]);

        $anonTx = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $expensive->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            (string) Str::uuid(),
        );

        $this->assertSame(0, $anonTx->points_earned);
        $this->assertSame(0, PointHistory::query()->count());

        $member = Member::factory()->bronze(transactions: 0, points: 10)->create();
        $smallTx = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $cheap->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $member,
            (string) Str::uuid(),
        );

        $this->assertSame(0, $smallTx->points_earned);
        $this->assertSame(10, $member->fresh()?->points_balance);
        $this->assertSame(1, $member->fresh()?->total_transactions);
        $this->assertSame(0, PointHistory::query()->count());
    }

    public function test_failed_sale_rolls_back_member_balance_and_point_history_blocks_mass_assignment(): void
    {
        $this->assertFalse((new PointHistory())->isFillable('amount'));

        try {
            (new PointHistory())->fill(['amount' => 500]);
            $this->fail('Mass assignment pada PointHistory seharusnya ditolak.');
        } catch (MassAssignmentException) {
            $this->addToAssertionCount(1);
        }

        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $member = Member::factory()->bronze(transactions: 4, points: 80)->create();
        $outOfStock = Product::factory()->create(['price' => 100000, 'stock' => 0]);

        try {
            app(CheckoutSale::class)->execute(
                $cashier,
                [['product_id' => $outOfStock->id, 'variant_id' => null, 'qty' => 1]],
                PaymentMethod::Qris,
                null,
                $member,
                (string) Str::uuid(),
            );
            $this->fail('Transaksi stok habis seharusnya gagal.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(80, $member->fresh()?->points_balance);
        $this->assertSame(4, $member->fresh()?->total_transactions);
        $this->assertSame(0, PointHistory::query()->count());
    }
}
