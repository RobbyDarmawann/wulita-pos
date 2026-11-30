<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Cashier\ProductGrid as CashierProductGrid;
use App\Livewire\Management\Products\Editor as ProductEditor;
use App\Livewire\Management\Products\Index as ProductsIndex;
use App\Livewire\Management\Products\Variants as ProductVariants;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinalPolishAndEmptyStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_areas_render_indonesian_titles_lang_id_and_no_template_english(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        Shift::factory()->create(['user_id' => $cashier->id]);
        $member = Member::factory()->create();

        $this->assertPageTitleAndIndonesianUi('/', 'Katalog Produk — Wulita Handmade');
        $this->assertPageTitleAndIndonesianUi('/login', 'Masuk — Wulita Handmade');
        $this->assertPageTitleAndIndonesianUi('/member/daftar', 'Daftar Member — Wulita Handmade');

        $ownerPages = [
            '/pemilik' => 'Dashboard — Wulita Handmade',
            '/pemilik/kategori' => 'Kategori — Wulita Handmade',
            '/pemilik/produk' => 'Produk — Wulita Handmade',
            '/pemilik/produk/tambah' => 'Kelola Produk — Wulita Handmade',
            '/pemilik/member' => 'Member — Wulita Handmade',
            '/pemilik/akun-kasir' => 'Akun Kasir — Wulita Handmade',
            '/pemilik/laporan' => 'Laporan Penjualan — Wulita Handmade',
            '/pemilik/laporan-penukaran' => 'Laporan Penukaran — Wulita Handmade',
        ];
        $this->actingAs($owner, 'web');
        foreach ($ownerPages as $url => $expectedTitle) {
            $this->assertPageTitleAndIndonesianUi($url, $expectedTitle);
        }
        auth()->guard('web')->logout();

        $cashierPages = [
            '/kasir' => 'Shift Kasir — Wulita Handmade',
            '/kasir/transaksi' => 'Transaksi — Wulita Handmade',
            '/kasir/penukaran' => 'Penukaran Poin — Wulita Handmade',
            '/kasir/riwayat' => 'Riwayat Transaksi — Wulita Handmade',
            '/kasir/riwayat-penukaran' => 'Riwayat Penukaran Poin — Wulita Handmade',
        ];
        $this->actingAs($cashier, 'web');
        foreach ($cashierPages as $url => $expectedTitle) {
            $this->assertPageTitleAndIndonesianUi($url, $expectedTitle);
        }
        auth()->guard('web')->logout();

        $memberPages = [
            '/member' => 'Beranda Member — Wulita Handmade',
            '/member/katalog' => 'Katalog Produk — Wulita Handmade',
            '/member/penukaran' => 'Penukaran Poin — Wulita Handmade',
            '/member/voucher' => 'Voucher Saya — Wulita Handmade',
            '/member/transaksi' => 'Riwayat Transaksi — Wulita Handmade',
            '/member/poin' => 'Riwayat Poin — Wulita Handmade',
        ];
        $this->actingAs($member, 'member');
        foreach ($memberPages as $url => $expectedTitle) {
            $this->assertPageTitleAndIndonesianUi($url, $expectedTitle);
        }
    }

    public function test_polite_empty_states_include_specific_sentence_and_action_across_areas(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $member = Member::factory()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada produk di katalog saat ini.')
            ->assertSee('Masuk Akun');

        $this->actingAs($member, 'member')
            ->get('/member/katalog')
            ->assertOk()
            ->assertSee('Belum ada produk di katalog saat ini.')
            ->assertSee('Kembali ke Beranda');
        $this->actingAs($member, 'member')
            ->get('/member/transaksi')
            ->assertOk()
            ->assertSee('Belum ada transaksi belanja yang tercatat pada akun member Anda.')
            ->assertSee('Lihat Katalog Produk');
        $this->actingAs($member, 'member')
            ->get('/member/poin')
            ->assertOk()
            ->assertSee('Belum ada riwayat perubahan poin pada akun member Anda.')
            ->assertSee('Lihat Katalog Produk');
        auth()->guard('member')->logout();

        $this->actingAs($cashier, 'web')
            ->get('/kasir')
            ->assertOk()
            ->assertSee('Belum ada riwayat shift untuk akun Anda.')
            ->assertSee('Buka Shift Pertama');
        $this->actingAs($cashier, 'web')
            ->get('/kasir/riwayat')
            ->assertOk()
            ->assertSee('Belum ada transaksi penjualan yang Anda proses.')
            ->assertSee('Buka Layar Transaksi');
        $this->actingAs($cashier, 'web')
            ->get('/kasir/riwayat-penukaran')
            ->assertOk()
            ->assertSee('Belum ada penukaran poin yang Anda proses.')
            ->assertSee('Buka Layar Penukaran');
        auth()->guard('web')->logout();

        $this->actingAs($owner, 'web')
            ->get('/pemilik')
            ->assertOk()
            ->assertSee('Seluruh stok produk dan varian masih aman di atas 5 unit.')
            ->assertSee('Lihat Semua Produk')
            ->assertSee('Buka Laporan Penjualan');
        $this->actingAs($owner, 'web')
            ->get('/pemilik/produk')
            ->assertOk()
            ->assertSee('Belum ada produk. Tambahkan produk pertama untuk mulai berjualan.')
            ->assertSee('Tambah Produk Pertama');
        $this->actingAs($owner, 'web')
            ->get('/pemilik/laporan')
            ->assertOk()
            ->assertSee('Tampilkan Bulan Ini');
        $this->actingAs($owner, 'web')
            ->get('/pemilik/laporan-penukaran')
            ->assertOk()
            ->assertSee('Tampilkan Bulan Ini');
        $this->actingAs($owner, 'web')
            ->get(route('pemilik.member.poin', $member))
            ->assertOk()
            ->assertSee('Kembali ke Daftar Member');
    }

    public function test_catalog_filter_reset_and_hardened_livewire_authorizations_enforce_roles(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Tas Karawo']);

        Livewire::actingAs($owner, 'web')
            ->test(ProductsIndex::class)
            ->set('search', 'TidakAda')
            ->assertSee('Tampilkan Semua Produk')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSee('Tas Karawo');

        Livewire::actingAs($cashier, 'web')
            ->test(ProductsIndex::class)
            ->assertForbidden();

        Livewire::actingAs($cashier, 'web')
            ->test(ProductEditor::class, ['product' => $product->id])
            ->assertForbidden();

        Livewire::actingAs($cashier, 'web')
            ->test(ProductVariants::class, ['productId' => $product->id])
            ->assertForbidden();

        Livewire::actingAs($owner, 'web')
            ->test(CashierProductGrid::class)
            ->assertForbidden();
    }

    private function assertPageTitleAndIndonesianUi(string $url, string $expectedTitle): void
    {
        $response = $this->get($url)->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString("<title>{$expectedTitle}</title>", $html);
        $this->assertStringNotContainsString('No Image', $html);
        $this->assertStringNotContainsString('>Submit<', $html);
        $this->assertStringNotContainsString('>Cancel<', $html);
    }
}
