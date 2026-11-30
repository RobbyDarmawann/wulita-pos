<?php

namespace Tests\Feature\Sale;

use App\Livewire\Cashier\CartPanel;
use App\Livewire\Cashier\History as CashierHistory;
use App\Livewire\Cashier\MemberPicker;
use App\Livewire\Cashier\PaymentPanel;
use App\Livewire\Cashier\ProductGrid;
use App\Livewire\Cashier\ReceiptModal;
use App\Livewire\Cashier\Transactions as CashierTransactions;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SaleAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string}>
     */
    public static function cashierSaleComponents(): array
    {
        return [
            'halaman transaksi' => [CashierTransactions::class],
            'grid produk' => [ProductGrid::class],
            'panel keranjang' => [CartPanel::class],
            'pemilih member' => [MemberPicker::class],
            'panel pembayaran' => [PaymentPanel::class],
            'modal struk' => [ReceiptModal::class],
            'halaman riwayat' => [CashierHistory::class],
        ];
    }

    public function test_guest_is_redirected_from_sale_and_history_routes_to_login(): void
    {
        $this->get('/kasir/transaksi')->assertRedirect('/login');
        $this->get('/kasir/riwayat')->assertRedirect('/login');
    }

    public function test_owner_member_and_inactive_cashier_are_forbidden_from_sale_and_history_routes(): void
    {
        $owner = User::factory()->pemilik()->create();
        $inactiveCashier = User::factory()->kasir()->inactive()->create();
        $member = Member::factory()->create();

        foreach ([$owner, $inactiveCashier] as $staff) {
            $this->actingAs($staff, 'web')->get('/kasir/transaksi')->assertForbidden();
            $this->actingAs($staff, 'web')->get('/kasir/riwayat')->assertForbidden();
        }

        $this->actingAs($member, 'member')->get('/kasir/transaksi')->assertForbidden();
        $this->actingAs($member, 'member')->get('/kasir/riwayat')->assertForbidden();
    }

    /**
     * @param  class-string  $component
     */
    #[DataProvider('cashierSaleComponents')]
    public function test_owner_member_and_inactive_cashier_are_forbidden_from_livewire_components(
        string $component,
    ): void {
        $this->actingAs(User::factory()->pemilik()->create(), 'web');
        Livewire::test($component)->assertForbidden();

        $this->actingAs(User::factory()->kasir()->inactive()->create(), 'web');
        Livewire::test($component)->assertForbidden();

        $this->actingAs(Member::factory()->create(), 'member');
        Livewire::test($component)->assertForbidden();
    }
}
