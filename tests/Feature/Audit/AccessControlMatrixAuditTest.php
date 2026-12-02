<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Loyalty\CreateRedemption;
use App\Actions\Sale\CheckoutSale;
use App\Actions\Shift\OpenShift;
use App\Enums\Level;
use App\Enums\PaymentMethod;
use App\Livewire\Cashier\History as CashierHistory;
use App\Livewire\Cashier\PaymentPanel;
use App\Livewire\Cashier\ReceiptModal;
use App\Livewire\Cashier\Redemptions as CashierRedemptions;
use App\Livewire\Cashier\Shifts as CashierShifts;
use App\Livewire\Management\Cashiers\Index as CashiersIndex;
use App\Livewire\Management\Categories\Index as CategoriesIndex;
use App\Livewire\Management\Products\Editor as ProductEditor;
use App\Livewire\Management\Reports\RedemptionReport;
use App\Livewire\Management\Reports\SalesReport;
use App\Livewire\Member\Transactions as MemberTransactions;
use App\Livewire\Member\Vouchers as MemberVouchers;
use App\Livewire\PublicCatalog;
use App\Livewire\PublicProductDetail;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class AccessControlMatrixAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_all_protected_routes(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $member = Member::factory()->create();

        $protectedUrls = [
            '/pemilik', '/pemilik/kategori', '/pemilik/produk', '/pemilik/produk/tambah',
            "/pemilik/produk/{$product->id}/ubah", '/pemilik/member', "/pemilik/member/{$member->id}",
            '/pemilik/akun-kasir', '/pemilik/laporan', '/pemilik/laporan-penukaran',
            '/kasir', '/kasir/transaksi', '/kasir/penukaran', '/kasir/riwayat', '/kasir/riwayat-penukaran',
            '/member', '/member/katalog', '/member/penukaran', '/member/voucher', '/member/transaksi', '/member/poin',
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_cross_role_http_routes_return_403_across_owner_cashier_and_member(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $inactiveCashier = User::factory()->kasir()->inactive()->create();
        $member = Member::factory()->create();
        $product = Product::factory()->create();

        $ownerUrls = [
            '/pemilik', '/pemilik/kategori', '/pemilik/produk', '/pemilik/produk/tambah',
            "/pemilik/produk/{$product->id}/ubah", '/pemilik/member', "/pemilik/member/{$member->id}",
            '/pemilik/akun-kasir', '/pemilik/laporan', '/pemilik/laporan-penukaran',
        ];
        $cashierUrls = ['/kasir', '/kasir/transaksi', '/kasir/penukaran', '/kasir/riwayat', '/kasir/riwayat-penukaran'];
        $memberUrls = ['/member', '/member/katalog', '/member/penukaran', '/member/voucher', '/member/transaksi'];

        foreach ($ownerUrls as $url) {
            $this->actingAs($cashier, 'web')->get($url)->assertForbidden();
        }
        foreach ($cashierUrls as $url) {
            $this->actingAs($owner, 'web')->get($url)->assertForbidden();
            $this->actingAs($inactiveCashier, 'web')->get($url)->assertForbidden();
        }
        foreach ($memberUrls as $url) {
            $this->actingAs($owner, 'web')->get($url)->assertForbidden();
            $this->actingAs($cashier, 'web')->get($url)->assertForbidden();
        }

        auth('web')->logout();
        foreach (array_merge($ownerUrls, $cashierUrls) as $url) {
            $this->actingAs($member, 'member')->get($url)->assertForbidden();
        }
    }

    public function test_livewire_actions_enforce_role_and_ownership_policies_on_denied_side(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashierOne = User::factory()->kasir()->create();
        $cashierTwo = User::factory()->kasir()->create();
        $memberOne = Member::factory()->create(['level' => Level::Gold, 'points_balance' => 900]);
        $memberTwo = Member::factory()->create(['level' => Level::Gold, 'points_balance' => 900]);

        app(OpenShift::class)->execute($cashierOne);
        app(OpenShift::class)->execute($cashierTwo);

        $product = Product::factory()->create([
            'price' => 60_000,
            'stock' => 10,
            'is_redeemable' => true,
            'point_price' => 100,
            'min_level' => Level::Bronze,
        ]);

        // Kasir ditolak memanggil komponen aksi milik Pemilik.
        Livewire::actingAs($cashierOne, 'web')->test(CategoriesIndex::class)->assertForbidden();
        Livewire::actingAs($cashierOne, 'web')->test(ProductEditor::class)->assertForbidden();
        Livewire::actingAs($cashierOne, 'web')->test(CashiersIndex::class)->assertForbidden();
        Livewire::actingAs($cashierOne, 'web')->test(SalesReport::class)->assertForbidden();
        Livewire::actingAs($cashierOne, 'web')->test(RedemptionReport::class)->assertForbidden();

        // Pemilik ditolak memanggil komponen operasional Kasir.
        Livewire::actingAs($owner, 'web')->test(CashierShifts::class)->assertForbidden();
        Livewire::actingAs($owner, 'web')->test(PaymentPanel::class)->assertForbidden();
        Livewire::actingAs($owner, 'web')->test(CashierRedemptions::class)->assertForbidden();

        // Kepemilikan lintas-kasir & lintas-member (K2, K15).
        $txOne = app(CheckoutSale::class)->execute(
            $cashierOne,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $memberOne,
            (string) Str::uuid(),
        );
        $voucherOne = app(CreateRedemption::class)->execute($memberOne, $product->id, null);

        Livewire::actingAs($cashierTwo, 'web')
            ->test(CashierHistory::class)
            ->call('showReceipt', $txOne->id)
            ->assertForbidden();
        Livewire::actingAs($cashierTwo, 'web')
            ->test(ReceiptModal::class)
            ->call('openReceipt', $txOne->id)
            ->assertForbidden();

        auth('web')->logout();
        $this->actingAs($memberTwo, 'member')->get("/pemilik/member/{$memberOne->id}")->assertForbidden();
        Livewire::actingAs($memberTwo, 'member')
            ->test(MemberTransactions::class)
            ->call('toggleDetail', $txOne->id)
            ->assertForbidden();
        Livewire::actingAs($memberTwo, 'member')
            ->test(MemberVouchers::class)
            ->call('cancelVoucher', $voucherOne->id)
            ->assertForbidden();
    }

    public function test_every_non_public_livewire_component_public_method_calls_authorize(): void
    {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Livewire')));

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(app_path()) + 1));
            if (str_starts_with($relative, 'Livewire/Forms/')) {
                continue;
            }

            $class = 'App\\' . str_replace(['/', '.php'], ['\\', ''], $relative);
            if (in_array($class, [PublicCatalog::class, PublicProductDetail::class], true)) {
                continue;
            }

            $reflection = new ReflectionClass($class);
            $lines = file($file->getPathname()) ?: [];

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getFileName() !== $file->getPathname()) {
                    continue;
                }
                $slice = implode('', array_slice(
                    $lines,
                    $method->getStartLine() - 1,
                    $method->getEndLine() - $method->getStartLine() + 1,
                ));
                $this->assertMatchesRegularExpression(
                    '/authorize(?:ForUser)?\(|authorizedMember\(/',
                    $slice,
                    "Metode publik {$class}::{$method->getName()} wajib memanggil otorisasi (K1).",
                );
            }
        }
    }
}
