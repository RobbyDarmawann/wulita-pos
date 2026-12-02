<?php

namespace Tests\Feature\Sale;

use App\Actions\Shift\OpenShift;
use App\Livewire\Cashier\CartPanel;
use App\Livewire\Cashier\MemberPicker;
use App\Livewire\Cashier\PaymentPanel;
use App\Livewire\Cashier\ProductGrid;
use App\Livewire\Cashier\ReceiptModal;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CashierScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_without_open_shift_sees_blocking_empty_state(): void
    {
        $cashier = User::factory()->kasir()->create();

        $this->actingAs($cashier)
            ->get('/kasir/transaksi')
            ->assertOk()
            ->assertSee('Anda belum memiliki shift kerja yang terbuka')
            ->assertSee('Buka Shift Sekarang')
            ->assertDontSee('Total Bayar');
    }

    public function test_subcomponents_complete_full_sale_flow_and_reset_on_new_sale(): void
    {
        $cashier = User::factory()->kasir()->create(['name' => 'Kasir Utama']);
        app(OpenShift::class)->execute($cashier);
        $member = Member::factory()->create(['name' => 'Nadia Putri', 'phone' => '081233445566']);
        $product = Product::factory()->create(['name' => 'Tas Anyam Pandan', 'price' => 75000, 'stock' => 4]);

        $this->actingAs($cashier);

        Livewire::test(ProductGrid::class)
            ->call('selectProduct', $product->id)
            ->assertDispatchedTo(CartPanel::class, 'cart-add', productId: $product->id, variantId: null);

        Livewire::test(CartPanel::class)
            ->call('addItem', $product->id, null)
            ->call('incrementItem', $product->id . '-0')
            ->assertSee('Tas Anyam Pandan')
            ->assertSee('Rp150.000');

        Livewire::test(MemberPicker::class)
            ->set('phoneInput', '081233445566')
            ->call('searchByPhone')
            ->assertSee('Nadia Putri')
            ->assertSee('Lepas Member');

        $payment = Livewire::test(PaymentPanel::class)
            ->set('amountPaidInput', '200000')
            ->assertSee('Rp50.000')
            ->call('pay')
            ->assertDispatched('sale-completed');

        $payment->assertHasNoErrors();
        $transaction = Transaction::query()->firstOrFail();

        Livewire::test(ReceiptModal::class)
            ->call('openReceipt', $transaction->id)
            ->assertSee('Wulita Handmade')
            ->assertSee($transaction->code)
            ->assertSee('Kasir Utama')
            ->assertSee('Nadia Putri')
            ->assertSee('Tas Anyam Pandan')
            ->assertSee('Rp200.000')
            ->assertSee('Rp50.000')
            ->call('startNewSale')
            ->assertDispatched('new-sale')
            ->assertDispatched('focus-product-search');

        Livewire::test(CartPanel::class)
            ->call('clearCart')
            ->assertSee('Keranjang masih kosong');

        Livewire::test(MemberPicker::class)
            ->call('resetPicker')
            ->assertDontSee('Nadia Putri');
    }

    public function test_selecting_product_with_variants_requires_choosing_variant_first(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $product = Product::factory()->create(['name' => 'Gelang Karawo', 'price' => 40000, 'stock' => 0]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Hijau',
            'price' => 45000,
            'stock' => 3,
        ]);

        $this->actingAs($cashier);

        Livewire::test(ProductGrid::class)
            ->call('selectProduct', $product->id)
            ->assertSet('variantProductId', $product->id)
            ->assertDispatched('open-confirm-modal', name: 'pilih-varian')
            ->assertSee('Hijau')
            ->call('selectVariant', $variant->id)
            ->assertDispatchedTo(CartPanel::class, 'cart-add', productId: $product->id, variantId: $variant->id);

        // Upaya menambahkan produk bervarian tanpa variantId langsung ke CartPanel ditolak.
        Livewire::test(CartPanel::class)
            ->call('addItem', $product->id, null)
            ->assertSee('Produk atau varian tidak valid.');
    }

    public function test_indonesian_validation_and_rate_limit_on_cashier_member_search(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $product = Product::factory()->create(['price' => 50000, 'stock' => 3]);

        $this->actingAs($cashier);
        session()->put('kasir.keranjang', [
            $product->id . '-0' => ['product_id' => $product->id, 'variant_id' => null, 'qty' => 1],
        ]);

        Livewire::test(PaymentPanel::class)
            ->set('amountPaidInput', '')
            ->call('pay')
            ->assertHasErrors([
                'amountPaidInput' => 'Masukkan nominal uang tunai yang diterima dari pelanggan.',
            ]);

        Livewire::test(PaymentPanel::class)
            ->set('amountPaidInput', '20000')
            ->call('pay')
            ->assertSee('Uang diterima kurang dari total belanja.');

        $picker = Livewire::test(MemberPicker::class)
            ->set('phoneInput', 'abc')
            ->call('searchByPhone')
            ->assertHasErrors(['phoneInput' => 'Nomor HP hanya boleh berisi angka.']);

        for ($i = 1; $i <= 30; $i++) {
            $picker->set('phoneInput', '081200009999')->call('searchByPhone')->assertHasNoErrors();
        }

        $picker->set('phoneInput', '081200009999')
            ->call('searchByPhone')
            ->assertHasErrors(['phoneInput']);

        $this->assertStringStartsWith(
            'Terlalu banyak pencarian member. Coba lagi dalam',
            $picker->errors()->first('phoneInput'),
        );
    }

    public function test_receipt_modal_shows_one_new_sale_button_normally_and_close_on_reprint(): void
    {
        $cashier = User::factory()->kasir()->create();
        $tx = Transaction::factory()->create(['user_id' => $cashier->id]);

        $this->actingAs($cashier);

        $normal = Livewire::test(ReceiptModal::class)->call('openReceipt', $tx->id);
        $normalHtml = $normal->html();

        $this->assertSame(1, substr_count($normalHtml, 'Transaksi Baru'));
        $this->assertSame(1, substr_count($normalHtml, 'wire:click="startNewSale"'));
        $this->assertSame(1, substr_count($normalHtml, 'window.print()'));
        $this->assertSame(2, substr_count($normalHtml, '<button'));
        $this->assertStringNotContainsString("\$el.closest('dialog').close()", $normalHtml);
        $normal->assertSee('Cetak Struk')
            ->assertDontSee('Tutup')
            ->assertDontSee('Batal')
            ->call('startNewSale')
            ->assertDispatched('close-confirm-modal')
            ->assertDispatched('new-sale')
            ->assertDispatched('focus-product-search');

        $reprint = Livewire::test(ReceiptModal::class, ['reprintMode' => true])->call('openReceipt', $tx->id);
        $reprintHtml = $reprint->html();

        $this->assertSame(1, substr_count($reprintHtml, 'Tutup'));
        $this->assertSame(1, substr_count($reprintHtml, 'window.print()'));
        $this->assertSame(2, substr_count($reprintHtml, '<button'));
        $reprint->assertSee('Cetak Struk')
            ->assertDontSee('Transaksi Baru')
            ->assertDontSee('startNewSale');
    }
}
