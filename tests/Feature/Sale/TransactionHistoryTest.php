<?php

namespace Tests\Feature\Sale;

use App\Actions\Sale\CheckoutSale;
use App\Actions\Shift\CloseShift;
use App\Actions\Shift\OpenShift;
use App\Enums\PaymentMethod;
use App\Livewire\Cashier\History as CashierHistory;
use App\Livewire\Cashier\ProductGrid;
use App\Livewire\Cashier\ReceiptModal;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_views_history_across_all_own_shifts_and_reprints_receipt(): void
    {
        $cashier = User::factory()->kasir()->create(['name' => 'Kasir Satu']);
        $product = Product::factory()->create(['name' => 'Kipas Anyam', 'price' => 30000, 'stock' => 10]);

        app(OpenShift::class)->execute($cashier);
        $firstSale = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 2]],
            PaymentMethod::Tunai,
            100000,
            null,
            (string) Str::uuid(),
        );
        app(CloseShift::class)->execute($cashier);

        app(OpenShift::class)->execute($cashier);
        $secondSale = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            (string) Str::uuid(),
        );

        $this->actingAs($cashier)
            ->get('/kasir/riwayat')
            ->assertOk()
            ->assertSee($firstSale->code)
            ->assertSee($secondSale->code);

        Livewire::test(CashierHistory::class)
            ->call('showReceipt', $firstSale->id)
            ->assertDispatchedTo(ReceiptModal::class, 'show-receipt', transactionId: $firstSale->id);

        Livewire::test(ReceiptModal::class, ['reprintMode' => true])
            ->call('openReceipt', $firstSale->id)
            ->assertSee('Cetak Ulang Struk')
            ->assertSee($firstSale->code)
            ->assertSee('Kipas Anyam')
            ->assertSee('Rp60.000')
            ->assertSee('Rp100.000')
            ->assertSee('Rp40.000');
    }

    public function test_cashier_only_sees_own_transactions_and_cannot_open_another_cashiers_receipt(): void
    {
        $cashierOne = User::factory()->kasir()->create();
        $cashierTwo = User::factory()->kasir()->create();

        $ownTx = Transaction::factory()->create(['user_id' => $cashierOne->id, 'code' => 'TRX-20261130-0011']);
        $otherTx = Transaction::factory()->create(['user_id' => $cashierTwo->id, 'code' => 'TRX-20261130-0022']);

        $this->actingAs($cashierOne)
            ->get('/kasir/riwayat')
            ->assertOk()
            ->assertSee($ownTx->code)
            ->assertDontSee($otherTx->code);

        $this->actingAs($cashierOne);
        Livewire::test(CashierHistory::class)
            ->call('showReceipt', $otherTx->id)
            ->assertForbidden();

        Livewire::test(ReceiptModal::class, ['reprintMode' => true])
            ->call('openReceipt', $otherTx->id)
            ->assertForbidden();
    }

    public function test_history_and_product_grid_queries_do_not_grow_between_five_and_fifty_rows(): void
    {
        $cashier = User::factory()->kasir()->create();
        $category = Category::factory()->create();
        Product::factory()->count(5)->create(['category_id' => $category->id]);
        Transaction::factory()->count(5)->create(['user_id' => $cashier->id]);

        $this->actingAs($cashier);
        DB::enableQueryLog();

        DB::flushQueryLog();
        Livewire::test(CashierHistory::class);
        $historyFive = count(DB::getQueryLog());

        DB::flushQueryLog();
        Livewire::test(ProductGrid::class);
        $gridFive = count(DB::getQueryLog());

        Product::factory()->count(45)->create(['category_id' => $category->id]);
        Transaction::factory()->count(45)->create(['user_id' => $cashier->id]);

        DB::flushQueryLog();
        Livewire::test(CashierHistory::class);
        $historyFifty = count(DB::getQueryLog());

        DB::flushQueryLog();
        Livewire::test(ProductGrid::class);
        $gridFifty = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($historyFive, $historyFifty);
        $this->assertSame($gridFive, $gridFifty);
    }
}
