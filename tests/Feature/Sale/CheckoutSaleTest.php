<?php

namespace Tests\Feature\Sale;

use App\Actions\Sale\CheckoutSale;
use App\Actions\Shift\OpenShift;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Livewire\Cashier\PaymentPanel;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutSaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_sale_of_two_products_decrements_stock_computes_change_and_snapshots_items(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 15, 0, 'Asia/Makassar'));
        $cashier = User::factory()->kasir()->create();
        $shift = app(OpenShift::class)->execute($cashier);
        $category = Category::factory()->create();

        $bag = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Tas Karawo Asli',
            'price' => 100000,
            'discount_price' => 80000,
            'stock' => 10,
        ]);

        $bracelet = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Gelang Manik',
            'price' => 50000,
            'stock' => 99,
        ]);
        $variantRed = ProductVariant::factory()->create([
            'product_id' => $bracelet->id,
            'name' => 'Merah',
            'price' => 55000,
            'stock' => 6,
        ]);

        $transaction = app(CheckoutSale::class)->execute(
            $cashier,
            [
                ['product_id' => $bag->id, 'variant_id' => null, 'qty' => 2],
                ['product_id' => $bracelet->id, 'variant_id' => $variantRed->id, 'qty' => 3],
            ],
            PaymentMethod::Tunai,
            350000,
            null,
            (string) Str::uuid(),
        );

        // Total = (2 x 80.000) + (3 x 55.000) = 325.000; kembalian = 25.000.
        $this->assertSame('TRX-20261130-0001', $transaction->code);
        $this->assertSame($shift->id, $transaction->shift_id);
        $this->assertNull($transaction->member_id);
        $this->assertSame(325000, $transaction->subtotal);
        $this->assertSame(325000, $transaction->total);
        $this->assertSame(PaymentMethod::Tunai, $transaction->payment_method);
        $this->assertSame(350000, $transaction->amount_paid);
        $this->assertSame(25000, $transaction->change_amount);
        $this->assertSame(0, $transaction->points_earned);
        $this->assertSame(TransactionStatus::Lunas, $transaction->status);

        $this->assertSame(8, $bag->fresh()?->stock);
        $this->assertSame(3, $variantRed->fresh()?->stock);

        // Ubah nama & harga produk sesudah transaksi; snapshot item tidak boleh berubah.
        $bag->update(['name' => 'Tas Nama Baru', 'price' => 250000, 'discount_price' => null]);
        $savedBagItem = $transaction->items()->where('product_id', $bag->id)->firstOrFail();
        $this->assertSame('Tas Karawo Asli', $savedBagItem->product_name);
        $this->assertSame(80000, $savedBagItem->price);
        $this->assertSame(160000, $savedBagItem->subtotal);

        Carbon::setTestNow();
    }

    public function test_qris_sale_and_variant_with_null_price_use_product_final_price(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $product = Product::factory()->create([
            'price' => 120000,
            'discount_price' => 95000,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Ukuran M',
            'price' => null,
            'stock' => 4,
        ]);

        $transaction = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => $variant->id, 'qty' => 2]],
            PaymentMethod::Qris,
            null,
            null,
            (string) Str::uuid(),
        );

        $this->assertSame(PaymentMethod::Qris, $transaction->payment_method);
        $this->assertSame(190000, $transaction->total);
        $this->assertSame(190000, $transaction->amount_paid);
        $this->assertSame(0, $transaction->change_amount);
        $this->assertSame(2, $variant->fresh()?->stock);
    }

    public function test_sale_with_member_links_to_member_and_credits_earned_points(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $member = Member::factory()->bronze()->create();
        $product = Product::factory()->create(['price' => 60000, 'stock' => 5]);

        $transaction = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $member,
            (string) Str::uuid(),
        );

        $this->assertSame($member->id, $transaction->member_id);
        $this->assertSame(60, $transaction->points_earned);
        $this->assertSame(60, $member->fresh()?->points_balance);
    }

    public function test_exceeding_stock_rolls_back_all_items_and_saves_no_transaction(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $first = Product::factory()->create(['name' => 'Dompet', 'price' => 40000, 'stock' => 5]);
        $second = Product::factory()->create(['name' => 'Gantungan Kunci', 'price' => 15000, 'stock' => 2]);

        try {
            app(CheckoutSale::class)->execute(
                $cashier,
                [
                    ['product_id' => $first->id, 'variant_id' => null, 'qty' => 2],
                    ['product_id' => $second->id, 'variant_id' => null, 'qty' => 3],
                ],
                PaymentMethod::Tunai,
                500000,
                null,
                (string) Str::uuid(),
            );
            $this->fail('Transaksi melebihi stok seharusnya ditolak.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('Gantungan Kunci', $exception->getMessage());
        }

        $this->assertSame(0, Transaction::query()->count());
        $this->assertSame(0, TransactionItem::query()->count());
        $this->assertSame(5, $first->fresh()?->stock);
        $this->assertSame(2, $second->fresh()?->stock);
    }

    public function test_locking_on_mysql_rejects_second_purchase_of_last_stock_and_never_goes_negative(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $product = Product::factory()->create(['name' => 'Bros Terakhir', 'price' => 35000, 'stock' => 1]);

        app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            (string) Str::uuid(),
        );

        $this->assertSame(0, $product->fresh()?->stock);

        try {
            app(CheckoutSale::class)->execute(
                $cashier,
                [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
                PaymentMethod::Qris,
                null,
                null,
                (string) Str::uuid(),
            );
            $this->fail('Pembelian kedua saat stok 0 seharusnya ditolak.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('tersisa 0', $exception->getMessage());
        }

        $this->assertSame(0, $product->fresh()?->stock);
        $this->assertSame(1, Transaction::query()->count());
    }

    public function test_fake_client_prices_and_totals_are_ignored_in_favor_of_server_recomputation(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $product = Product::factory()->create(['price' => 85000, 'discount_price' => null, 'stock' => 5]);

        $this->actingAs($cashier);
        session()->put('kasir.keranjang', [
            $product->id . '-0' => [
                'product_id' => $product->id,
                'variant_id' => null,
                'qty' => 2,
                'price' => 100,
                'subtotal' => 200,
                'total' => 200,
            ],
        ]);

        Livewire::test(PaymentPanel::class)
            ->call('chooseMethod', 'qris')
            ->call('pay')
            ->assertDispatched('sale-completed');

        $transaction = Transaction::query()->firstOrFail();
        $this->assertSame(170000, $transaction->subtotal);
        $this->assertSame(170000, $transaction->total);
        $this->assertSame(85000, $transaction->items()->firstOrFail()->price);
    }

    public function test_duplicate_checkout_token_is_rejected_and_daily_codes_increment(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 11, 0, 0, 'Asia/Makassar'));
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $product = Product::factory()->create(['price' => 25000, 'stock' => 5]);
        $sameToken = (string) Str::uuid();

        $first = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            $sameToken,
        );

        try {
            app(CheckoutSale::class)->execute(
                $cashier,
                [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
                PaymentMethod::Qris,
                null,
                null,
                $sameToken,
            );
            $this->fail('Token checkout yang sama seharusnya ditolak.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('sudah diproses', $exception->getMessage());
        }

        $this->assertSame(1, Transaction::query()->count());
        $this->assertSame(4, $product->fresh()?->stock);

        $second = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            (string) Str::uuid(),
        );

        $this->assertSame('TRX-20261130-0001', $first->code);
        $this->assertSame('TRX-20261130-0002', $second->code);
        Carbon::setTestNow();
    }

    public function test_checkout_without_open_shift_fails_and_models_block_mass_assignment(): void
    {
        $cashier = User::factory()->kasir()->create();
        $product = Product::factory()->create(['price' => 30000, 'stock' => 5]);

        $this->assertFalse((new Transaction())->isFillable('total'));
        $this->assertFalse((new TransactionItem())->isFillable('price'));

        try {
            (new Transaction())->fill(['total' => 100]);
            $this->fail('Mass assignment pada Transaction seharusnya ditolak.');
        } catch (MassAssignmentException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(DomainException::class);
        app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            (string) Str::uuid(),
        );
    }
}
