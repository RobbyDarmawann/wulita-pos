<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Loyalty\CreateRedemption;
use App\Actions\Loyalty\ProcessRedemption;
use App\Actions\Shift\OpenShift;
use App\Enums\Level;
use App\Enums\Role;
use App\Livewire\Cashier\MemberPicker;
use App\Livewire\Cashier\PaymentPanel;
use App\Livewire\Cashier\ProductGrid;
use App\Livewire\Cashier\Redemptions as CashierRedemptions;
use App\Livewire\Management\Members\Index as MembersIndex;
use App\Livewire\Management\Products\Editor as ProductEditor;
use App\Livewire\Management\Products\Index as ProductsIndex;
use App\Livewire\Management\Reports\RedemptionReport;
use App\Livewire\Management\Reports\SalesReport;
use App\Livewire\Member\Catalog as MemberCatalog;
use App\Livewire\PublicCatalog;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\StafSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Tests\Concerns\MakesImages;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use MakesImages;
    use RefreshDatabase;

    public function test_sql_injection_payloads_on_all_search_fields_stay_bound_and_harmless(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $member = Member::factory()->create();
        app(OpenShift::class)->execute($cashier);
        Product::factory()->create(['name' => 'Tas Aman']);

        $payload = "' OR 1=1; DROP TABLE products; --";

        Livewire::test(PublicCatalog::class)->set('search', $payload)->assertOk();
        Livewire::actingAs($member, 'member')->test(MemberCatalog::class)->set('search', $payload)->assertOk();
        auth('member')->logout();

        Livewire::actingAs($cashier, 'web')->test(ProductGrid::class)->set('search', $payload)->assertOk();
        Livewire::actingAs($cashier, 'web')
            ->test(MemberPicker::class)
            ->set('phoneInput', $payload)
            ->call('searchByPhone')
            ->assertHasErrors(['phoneInput']);
        Livewire::actingAs($cashier, 'web')
            ->test(CashierRedemptions::class)
            ->set('voucherCodeInput', $payload)
            ->call('lookupVoucher')
            ->set('phoneInput', $payload)
            ->call('searchMember');

        Livewire::actingAs($owner, 'web')
            ->test(ProductsIndex::class)
            ->set('search', $payload)
            ->set('categoryFilter', $payload)
            ->assertOk();
        Livewire::actingAs($owner, 'web')
            ->test(MembersIndex::class)
            ->set('searchInput', $payload)
            ->call('applySearch')
            ->assertOk();

        $this->assertSame(1, Product::query()->count());
    }

    public function test_xss_in_product_and_member_names_is_escaped_across_all_areas(): void
    {
        $xssProduct = '<script>alert("xss-produk")</script>';
        $xssMember = '<img src=x onerror=alert("xss-member")>';

        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id, 'name' => $xssProduct, 'stock' => 5]);
        $member = Member::factory()->create(['name' => $xssMember]);

        $publicHtml = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString($xssProduct, (string) $publicHtml);
        $this->assertStringContainsString(e($xssProduct), (string) $publicHtml);

        $cashierHtml = $this->actingAs($cashier, 'web')->get('/kasir/transaksi')->assertOk()->getContent();
        $this->assertStringNotContainsString($xssProduct, (string) $cashierHtml);

        $ownerProdHtml = $this->actingAs($owner, 'web')->get('/pemilik/produk')->assertOk()->getContent();
        $ownerMemHtml = $this->actingAs($owner, 'web')->get('/pemilik/member')->assertOk()->getContent();
        $this->assertStringNotContainsString($xssProduct, (string) $ownerProdHtml);
        $this->assertStringNotContainsString($xssMember, (string) $ownerMemHtml);
        $this->assertStringContainsString(e($xssMember), (string) $ownerMemHtml);

        auth('web')->logout();
        $memberHomeHtml = $this->actingAs($member, 'member')->get('/member')->assertOk()->getContent();
        $this->assertStringNotContainsString($xssMember, (string) $memberHomeHtml);
        $this->assertStringContainsString(e($xssMember), (string) $memberHomeHtml);
    }

    public function test_mass_assignment_and_locked_property_tampering_are_blocked(): void
    {
        $this->post('/member/daftar', [
            'name' => 'Pelanggan Uji',
            'phone' => '081399887766',
            'password' => 'rahasia1',
            'password_confirmation' => 'rahasia1',
            'level' => 'gold',
            'points_balance' => 999_999,
            'total_transactions' => 99,
            'role' => 'pemilik',
        ])->assertRedirect(route('member.beranda'));

        $member = Member::query()->where('phone', '081399887766')->firstOrFail();
        $this->assertSame(Level::Bronze, $member->level);
        $this->assertSame(0, $member->points_balance);
        $this->assertSame(0, $member->total_transactions);

        $user = (new User())->fill([
            'name' => 'Uji',
            'username' => 'uji',
            'role' => Role::Pemilik,
            'is_active' => true,
        ]);
        $this->assertNull($user->role);

        auth('member')->logout();
        $owner = User::factory()->pemilik()->create();
        $existing = Product::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($owner, 'web')
            ->test(ProductEditor::class)
            ->set('productId', $existing->id);
    }

    public function test_product_upload_rejects_svg_php_fake_jpg_and_oversized_and_randomizes_name(): void
    {
        Storage::fake('public');
        $owner = User::factory()->pemilik()->create();
        $category = Category::factory()->create();

        $badUploads = [
            $this->makeSvgFile(),
            $this->makePhpFile(),
            $this->makeTextAsJpg(),
            $this->makeOversizedImage(),
        ];

        foreach ($badUploads as $bad) {
            Livewire::actingAs($owner, 'web')
                ->test(ProductEditor::class)
                ->set('form.image', $bad)
                ->assertHasErrors('form.image');
        }

        Livewire::actingAs($owner, 'web')
            ->test(ProductEditor::class)
            ->set('form.category_id', (string) $category->id)
            ->set('form.name', 'Anyaman Valid')
            ->set('form.price', '80000')
            ->set('form.stock', '4')
            ->set('form.image', $this->makeValidJpg())
            ->call('save')
            ->assertHasNoErrors();

        $saved = Product::query()->where('name', 'Anyaman Valid')->firstOrFail();
        $this->assertNotNull($saved->image);
        $this->assertStringNotContainsString('test.jpg', $saved->image);
    }

    public function test_fake_client_prices_are_ignored_and_excel_neutralizes_formula_injection(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $product = Product::factory()->create([
            'name' => '=1+1',
            'price' => 120_000,
            'stock' => 5,
            'is_redeemable' => true,
            'point_price' => 100,
            'min_level' => Level::Bronze,
        ]);
        $member = Member::factory()->create([
            'name' => '=1+1',
            'phone' => '081277778888',
            'level' => Level::Gold,
            'points_balance' => 500,
        ]);

        // Kirim atribut palsu price/total pada item keranjang di session -> tetap dihitung ulang Rp120.000 (K16).
        $this->actingAs($cashier, 'web');
        Livewire::test(MemberPicker::class)->set('phoneInput', '081277778888')->call('searchByPhone');
        session()->put('kasir.keranjang', [
            $product->id . '-0' => [
                'product_id' => $product->id,
                'variant_id' => null,
                'qty' => 1,
                'price' => 1,
                'total' => 1,
            ],
        ]);

        Livewire::test(PaymentPanel::class)->call('chooseMethod', 'qris')->call('pay')->assertHasNoErrors();
        $this->assertDatabaseHas('transactions', ['total' => 120_000, 'subtotal' => 120_000]);

        $voucher = app(CreateRedemption::class)->execute($member->fresh(), $product->id, null);
        app(ProcessRedemption::class)->execute($voucher->id, $cashier);

        $salesDl = Livewire::actingAs($owner, 'web')->test(SalesReport::class)->call('exportExcel');
        $salesSheet = $this->loadWorksheet($salesDl->effects['download']['content']);
        $this->assertSame('=1+1', $salesSheet->getCell('D2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $salesSheet->getCell('D2')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $salesSheet->getCell('E2')->getDataType());
        $this->assertSame(DataType::TYPE_NUMERIC, $salesSheet->getCell('H2')->getDataType());

        $redDl = Livewire::actingAs($owner, 'web')->test(RedemptionReport::class)->call('exportExcel');
        $redSheet = $this->loadWorksheet($redDl->effects['download']['content']);
        $this->assertSame('=1+1', $redSheet->getCell('C2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $redSheet->getCell('C2')->getDataType());
        $this->assertSame(DataType::TYPE_NUMERIC, $redSheet->getCell('E2')->getDataType());
    }

    public function test_seeders_refuse_production_and_error_pages_do_not_leak_internals(): void
    {
        foreach ([StafSeeder::class, DemoSeeder::class] as $seederClass) {
            try {
                $this->app->make($seederClass)->run();
                $this->fail("{$seederClass} wajib menolak dijalankan di luar APP_ENV=local.");
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('lingkungan lokal', $exception->getMessage());
            }
        }

        foreach ([403, 404, 419, 429, 500, 503] as $status) {
            $html = view("errors.{$status}")->render();
            $this->assertStringNotContainsString('SQLSTATE', $html);
            $this->assertStringNotContainsString('vendor\\', $html);
            $this->assertStringNotContainsString('Stack trace', $html);
        }
    }

    private function loadWorksheet(string $base64): \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet
    {
        $tmp = tempnam(sys_get_temp_dir(), 'k17_') . '.xlsx';
        file_put_contents($tmp, (string) base64_decode($base64, true));
        try {
            return IOFactory::load($tmp)->getActiveSheet();
        } finally {
            @unlink($tmp);
        }
    }
}
