<?php

namespace Tests\Feature\Member;

use App\Livewire\Cashier\Transactions as CashierTransactions;
use App\Livewire\Management\Members\Index as MembersIndex;
use App\Livewire\Member\Catalog as MemberCatalog;
use App\Livewire\Member\Home as MemberHome;
use App\Livewire\Staff\RegisterMember;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MemberAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function staffProtectedUrls(): array
    {
        return [
            'pemilik dashboard' => ['/pemilik'],
            'pemilik kategori' => ['/pemilik/kategori'],
            'pemilik produk' => ['/pemilik/produk'],
            'pemilik member' => ['/pemilik/member'],
            'kasir shift' => ['/kasir'],
            'kasir transaksi' => ['/kasir/transaksi'],
            'kasir penukaran' => ['/kasir/penukaran'],
            'kasir riwayat' => ['/kasir/riwayat'],
            'login staf' => ['/login'],
        ];
    }

    public function test_guest_is_redirected_from_member_area_to_member_login(): void
    {
        $this->get('/member')->assertRedirect('/member/login');
        $this->get('/member/katalog')->assertRedirect('/member/login');
    }

    #[DataProvider('staffProtectedUrls')]
    public function test_member_is_forbidden_from_owner_and_cashier_routes(string $url): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member, 'member')->get($url)->assertForbidden();
    }

    public function test_member_is_forbidden_from_staff_livewire_components(): void
    {
        $member = Member::factory()->create();
        $this->actingAs($member, 'member');

        Livewire::test(MembersIndex::class)->assertForbidden();
        Livewire::test(RegisterMember::class)->assertForbidden();
        Livewire::test(CashierTransactions::class)->assertForbidden();
    }

    public function test_owner_and_cashier_are_forbidden_from_member_login_and_member_area(): void
    {
        foreach ([User::factory()->pemilik()->create(), User::factory()->kasir()->create()] as $staff) {
            $this->actingAs($staff, 'web');

            $this->get('/member/login')->assertForbidden();
            $this->post('/member/login', ['phone' => '081234567890', 'password' => 'member123'])
                ->assertForbidden();
            $this->get('/member')->assertForbidden();
            $this->get('/member/katalog')->assertForbidden();

            Livewire::test(MemberHome::class)->assertForbidden();
            Livewire::test(MemberCatalog::class)->assertForbidden();
        }
    }

    public function test_cashier_cannot_open_owner_member_list_and_owner_cannot_open_cashier_transactions(): void
    {
        $cashier = User::factory()->kasir()->create();
        $owner = User::factory()->pemilik()->create();
        $inactiveCashier = User::factory()->kasir()->inactive()->create();

        $this->actingAs($cashier)->get('/pemilik/member')->assertForbidden();
        $this->actingAs($cashier);
        Livewire::test(MembersIndex::class)->assertForbidden();

        $this->actingAs($owner)->get('/kasir/transaksi')->assertForbidden();
        $this->actingAs($owner);
        Livewire::test(CashierTransactions::class)->assertForbidden();

        $this->actingAs($inactiveCashier);
        Livewire::test(RegisterMember::class)->assertForbidden();
    }
}
