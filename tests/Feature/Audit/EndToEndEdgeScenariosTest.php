<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Loyalty\CreateRedemption;
use App\Actions\Loyalty\ProcessRedemption;
use App\Actions\Sale\CheckoutSale;
use App\Actions\Shift\OpenShift;
use App\Enums\Level;
use App\Enums\PaymentMethod;
use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\Redemption;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EndToEndEdgeScenariosTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_item_sale_where_last_item_lacks_stock_rolls_back_all_items(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $firstProduct = Product::factory()->create(['name' => 'Tas Rotan', 'price' => 90_000, 'stock' => 6]);
        $lastProduct = Product::factory()->create(['name' => 'Bros Karawo', 'price' => 35_000, 'stock' => 1]);

        try {
            app(CheckoutSale::class)->execute(
                $cashier,
                [
                    ['product_id' => $firstProduct->id, 'variant_id' => null, 'qty' => 2],
                    ['product_id' => $lastProduct->id, 'variant_id' => null, 'qty' => 3],
                ],
                PaymentMethod::Tunai,
                285_000,
                null,
                (string) Str::uuid(),
            );
            $this->fail('Transaksi seharusnya gagal karena stok item terakhir tidak mencukupi.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('tersisa 1', $exception->getMessage());
        }

        $this->assertSame(6, $firstProduct->fresh()->stock);
        $this->assertSame(1, $lastProduct->fresh()->stock);
        $this->assertSame(0, Transaction::query()->count());
        $this->assertSame(0, TransactionItem::query()->count());
    }

    public function test_double_click_pay_with_same_checkout_token_records_only_one_transaction(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $product = Product::factory()->create(['price' => 50_000, 'stock' => 5]);
        $token = (string) Str::uuid();
        $items = [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]];

        $tx = app(CheckoutSale::class)->execute($cashier, $items, PaymentMethod::Qris, null, null, $token);
        $this->assertNotNull($tx->id);

        try {
            app(CheckoutSale::class)->execute($cashier, $items, PaymentMethod::Qris, null, null, $token);
            $this->fail('Klik ganda dengan token yang sama seharusnya ditolak.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('sudah diproses', $exception->getMessage());
        }

        $this->assertSame(1, Transaction::query()->count());
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_processing_same_voucher_twice_rejects_second_attempt(): void
    {
        $cashier = User::factory()->kasir()->create();
        $member = Member::factory()->create(['level' => Level::Silver, 'points_balance' => 400]);
        (new PointHistory())->forceFill(['member_id' => $member->id, 'amount' => 400, 'description' => 'Awal'])->save();

        $product = Product::factory()->create([
            'stock' => 5,
            'is_redeemable' => true,
            'point_price' => 150,
            'min_level' => Level::Bronze,
        ]);

        $voucher = app(CreateRedemption::class)->execute($member, $product->id, null);
        app(ProcessRedemption::class)->execute($voucher->id, $cashier);

        try {
            app(ProcessRedemption::class)->execute($voucher->id, $cashier);
            $this->fail('Pemrosesan kedua pada voucher yang sama seharusnya ditolak.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('sudah pernah diproses', $exception->getMessage());
        }

        $this->assertSame(RedemptionStatus::Terpakai, $voucher->fresh()->status);
        $this->assertSame(250, $member->fresh()->points_balance);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_voucher_processing_is_rejected_if_member_balance_drops_below_cost(): void
    {
        $cashier = User::factory()->kasir()->create();
        $member = Member::factory()->create(['level' => Level::Silver, 'points_balance' => 300]);
        (new PointHistory())->forceFill(['member_id' => $member->id, 'amount' => 300, 'description' => 'Awal'])->save();

        $firstReward = Product::factory()->create([
            'stock' => 4,
            'is_redeemable' => true,
            'point_price' => 200,
            'min_level' => Level::Bronze,
        ]);
        $secondReward = Product::factory()->create([
            'stock' => 7,
            'is_redeemable' => true,
            'point_price' => 200,
            'min_level' => Level::Bronze,
        ]);

        $voucherOne = app(CreateRedemption::class)->execute($member, $firstReward->id, null);
        $voucherTwo = app(CreateRedemption::class)->execute($member, $secondReward->id, null);

        // Voucher pertama menghabiskan 200 poin sehingga sisa saldo tinggal 100 poin (< 200 poin).
        app(ProcessRedemption::class)->execute($voucherOne->id, $cashier);

        try {
            app(ProcessRedemption::class)->execute($voucherTwo->id, $cashier);
            $this->fail('Voucher kedua seharusnya ditolak karena sisa saldo tidak cukup.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('Saldo poin member tidak mencukupi', $exception->getMessage());
        }

        $this->assertSame(100, $member->fresh()->points_balance);
        $this->assertSame(7, $secondReward->fresh()->stock);
        $this->assertSame(RedemptionStatus::Menunggu, $voucherTwo->fresh()->status);
    }

    public function test_two_purchases_for_last_stock_unit_allow_exactly_one_and_never_go_negative(): void
    {
        $cashierOne = User::factory()->kasir()->create();
        $cashierTwo = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashierOne);
        app(OpenShift::class)->execute($cashierTwo);

        $lastUnitProduct = Product::factory()->create(['name' => 'Upia Terakhir', 'price' => 80_000, 'stock' => 1]);
        $items = [['product_id' => $lastUnitProduct->id, 'variant_id' => null, 'qty' => 1]];

        $successCount = 0;
        $rejectedCount = 0;

        foreach ([[$cashierOne, (string) Str::uuid()], [$cashierTwo, (string) Str::uuid()]] as [$actor, $token]) {
            try {
                app(CheckoutSale::class)->execute($actor, $items, PaymentMethod::Qris, null, null, $token);
                $successCount++;
            } catch (DomainException) {
                $rejectedCount++;
            }
        }

        $this->assertSame(1, $successCount);
        $this->assertSame(1, $rejectedCount);
        $this->assertSame(0, $lastUnitProduct->fresh()->stock);
        $this->assertGreaterThanOrEqual(0, $lastUnitProduct->fresh()->stock);
        $this->assertSame(1, Redemption::query()->count() + Transaction::query()->count());
    }
}
