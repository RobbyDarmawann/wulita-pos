<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function ownerPages(): array
    {
        return [
            'dashboard' => ['/pemilik', 'Dashboard'],
            'kategori' => ['/pemilik/kategori', 'Kategori'],
            'produk' => ['/pemilik/produk', 'Produk'],
            'member' => ['/pemilik/member', 'Member'],
            'akun kasir' => ['/pemilik/akun-kasir', 'Akun Kasir'],
            'laporan' => ['/pemilik/laporan', 'Laporan Penjualan'],
            'laporan penukaran' => ['/pemilik/laporan-penukaran', 'Laporan Penukaran'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function cashierPages(): array
    {
        return [
            'shift' => ['/kasir', 'Shift'],
            'transaksi' => ['/kasir/transaksi', 'Transaksi'],
            'penukaran' => ['/kasir/penukaran', 'Penukaran Poin'],
            'riwayat' => ['/kasir/riwayat', 'Riwayat'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function ownerUrls(): array
    {
        return array_map(fn (array $page) => [$page[0]], self::ownerPages());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function cashierUrls(): array
    {
        return array_map(fn (array $page) => [$page[0]], self::cashierPages());
    }

    #[DataProvider('ownerPages')]
    public function test_owner_can_open_owner_pages(string $url, string $title): void
    {
        $this->actingAs(User::factory()->pemilik()->create())->get($url)->assertOk()->assertSee($title);
    }

    #[DataProvider('ownerUrls')]
    public function test_cashier_is_forbidden_from_owner_pages(string $url): void
    {
        $this->actingAs(User::factory()->kasir()->create())->get($url)->assertForbidden();
    }

    #[DataProvider('ownerUrls')]
    public function test_guest_is_redirected_from_owner_pages_to_login(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
    }

    #[DataProvider('cashierPages')]
    public function test_cashier_can_open_cashier_pages(string $url, string $title): void
    {
        $this->actingAs(User::factory()->kasir()->create())->get($url)->assertOk()->assertSee($title);
    }

    #[DataProvider('cashierUrls')]
    public function test_owner_is_forbidden_from_cashier_pages(string $url): void
    {
        $this->actingAs(User::factory()->pemilik()->create())->get($url)->assertForbidden();
    }

    #[DataProvider('cashierUrls')]
    public function test_guest_is_redirected_from_cashier_pages_to_login(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
    }

    public function test_deactivated_user_with_open_session_is_forbidden(): void
    {
        $this->actingAs(User::factory()->pemilik()->inactive()->create())->get('/pemilik')->assertForbidden();
    }

    public function test_root_sends_each_role_to_its_own_area(): void
    {
        $this->actingAs(User::factory()->pemilik()->create())->get('/')->assertRedirect('/pemilik');
        $this->actingAs(User::factory()->kasir()->create())->get('/')->assertRedirect('/kasir');
    }

    public function test_logged_in_user_opening_login_page_is_sent_to_own_area(): void
    {
        $this->actingAs(User::factory()->pemilik()->create())->get('/login')->assertRedirect('/pemilik');
        $this->actingAs(User::factory()->kasir()->create())->get('/login')->assertRedirect('/kasir');
    }
}
