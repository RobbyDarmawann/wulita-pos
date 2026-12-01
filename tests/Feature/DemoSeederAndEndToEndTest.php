<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Level;
use App\Enums\RedemptionStatus;
use App\Livewire\Cashier\CartPanel;
use App\Livewire\Cashier\MemberPicker;
use App\Livewire\Cashier\PaymentPanel;
use App\Livewire\Cashier\Redemptions as CashierRedemptions;
use App\Livewire\Cashier\Shifts as CashierShifts;
use App\Livewire\Management\Dashboard as OwnerDashboard;
use App\Livewire\Management\Reports\RedemptionReport;
use App\Livewire\Management\Reports\SalesReport;
use App\Livewire\Member\Points as MemberPoints;
use App\Livewire\Member\Redemptions as MemberRedemptions;
use App\Livewire\Member\Transactions as MemberTransactions;
use App\Models\Category;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redemption;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Tests\TestCase;

class DemoSeederAndEndToEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_refuses_to_run_outside_local_environment(): void
    {
        try {
            $this->app->make(DemoSeeder::class)->run();
            $this->fail('DemoSeeder seharusnya menolak berjalan di luar lingkungan lokal.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('lingkungan lokal', $exception->getMessage());
        }

        $this->assertSame(0, Category::query()->count());
        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, Member::query()->count());
    }

    public function test_database_seeder_is_idempotent_and_satisfies_all_prompt10_invariants(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])->assertExitCode(0);
        $firstSnapshot = $this->snapshotCounts();

        // Jalankan ulang DatabaseSeeder untuk membuktikan tidak ada baris ganda tercipta.
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])->assertExitCode(0);
        $this->assertSame($firstSnapshot, $this->snapshotCounts());

        $this->assertSame(2, $firstSnapshot['users']);
        $this->assertSame(3, $firstSnapshot['categories']);
        $this->assertGreaterThanOrEqual(12, $firstSnapshot['products']);
        $this->assertGreaterThanOrEqual(3, Product::query()->has('variants')->count());

        $redeemableLevels = Product::query()
            ->where('is_redeemable', true)
            ->pluck('min_level')
            ->unique()
            ->all();
        $this->assertContains(Level::Bronze, $redeemableLevels);
        $this->assertContains(Level::Silver, $redeemableLevels);
        $this->assertContains(Level::Gold, $redeemableLevels);

        $expectedMembers = [
            '081200000001' => [Level::Bronze, 3, 120],
            '081200000002' => [Level::Silver, 15, 480],
            '081200000003' => [Level::Gold, 35, 1500],
        ];

        foreach ($expectedMembers as $phone => [$level, $txCount, $points]) {
            $member = Member::query()->where('phone', $phone)->firstOrFail();
            $this->assertTrue(Hash::check('member123', $member->password));
            $this->assertSame($level, $member->level);
            $this->assertSame($txCount, $member->total_transactions);
            $this->assertSame($points, $member->points_balance);

            $ledgerRows = PointHistory::query()->where('member_id', $member->id)->get();
            $this->assertCount(1, $ledgerRows);
            $this->assertSame(DemoSeeder::INITIAL_LEDGER_NOTE, $ledgerRows->first()->description);
            $this->assertSame($points, (int) $ledgerRows->sum('amount'));
            $this->assertSame($txCount, Transaction::query()->where('member_id', $member->id)->count());
            $earnedSum = (int) Transaction::query()->where('member_id', $member->id)->sum('points_earned');
            $this->assertSame($points, $earnedSum);
        }

        // Katalog publik tamu menampilkan produk tanpa gambar rusak.
        $this->get('/')->assertOk()->assertSee('Tas Anyaman Pandan Karawo')->assertDontSee('No Image');
    }

    public function test_complete_uji_demo_end_to_end_presentation_scenario_succeeds(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])->assertExitCode(0);

        $owner = User::query()->where('username', 'pemilik')->firstOrFail();
        $cashier = User::query()->where('username', 'kasir1')->firstOrFail();
        $ilham = Member::query()->where('phone', '081200000002')->firstOrFail();

        $basket = Product::query()->where('slug', 'keranjang-rotan-bele-bulat')->firstOrFail();
        $peci = Product::query()->where('slug', 'peci-upia-karanji-gorontalo')->firstOrFail();
        $peciM = ProductVariant::query()
            ->where('product_id', $peci->id)
            ->where('name', 'Ukuran M')
            ->firstOrFail();
        $walletPromo = Product::query()->where('slug', 'dompet-anyam-eceng-gondok')->firstOrFail();
        $pouchReward = Product::query()->where('slug', 'pouch-rajut-motif-pinang')->firstOrFail();

        // Langkah 1: Kasir membuka shift kerja.
        $this->actingAs($cashier, 'web');
        Livewire::test(CashierShifts::class)
            ->call('openShift')
            ->assertSee('Shift kerja berhasil dibuka');

        // Langkah 2: Transaksi penjualan tunai terkait member Silver (Rp195.000 -> +292 poin).
        Livewire::test(CartPanel::class)
            ->call('addItem', $basket->id, null)
            ->call('addItem', $peci->id, $peciM->id)
            ->assertSee('Rp195.000');

        Livewire::test(MemberPicker::class)
            ->set('phoneInput', '081200000002')
            ->call('searchByPhone')
            ->assertSee('Ilham Monoarfa');

        Livewire::test(PaymentPanel::class)
            ->set('amountPaidInput', '200000')
            ->assertSee('Rp5.000')
            ->call('pay')
            ->assertHasNoErrors()
            ->assertDispatched('sale-completed');

        $cashTx = Transaction::query()->latest('id')->firstOrFail();
        $this->assertSame(195_000, $cashTx->total);
        $this->assertSame(292, $cashTx->points_earned);

        // Langkah 3: Transaksi penjualan QRIS umum (2 x Rp55.000 harga promo = Rp110.000).
        Livewire::test(CartPanel::class)->call('clearCart');
        Livewire::test(MemberPicker::class)->call('resetPicker');

        Livewire::test(CartPanel::class)
            ->call('addItem', $walletPromo->id, null)
            ->call('incrementItem', $walletPromo->id . '-0')
            ->assertSee('Rp110.000');

        Livewire::test(PaymentPanel::class)
            ->call('chooseMethod', 'qris')
            ->call('pay')
            ->assertHasNoErrors()
            ->assertDispatched('sale-completed');

        // Langkah 4: Member membuat voucher penukaran poin (Model B: poin & stok belum berkurang).
        $this->logoutAllGuards();
        $this->actingAs($ilham->fresh(), 'member');

        Livewire::test(MemberRedemptions::class)
            ->assertSee('Terkunci (Level Gold)')
            ->call('createVoucher', $pouchReward->id)
            ->assertRedirect(route('member.voucher'));

        $voucher = Redemption::query()->where('member_id', $ilham->id)->latest('id')->firstOrFail();
        $this->assertSame(RedemptionStatus::Menunggu, $voucher->status);
        $this->assertSame(772, $ilham->fresh()->points_balance);
        $this->assertSame(18, $pouchReward->fresh()->stock);

        // Langkah 5: Kasir memproses voucher penukaran poin di toko.
        $this->logoutAllGuards();
        $this->actingAs($cashier, 'web');

        Livewire::test(CashierRedemptions::class)
            ->set('voucherCodeInput', $voucher->code)
            ->call('lookupVoucher')
            ->assertSet('activeRedemptionId', $voucher->id)
            ->call('processActiveRedemption')
            ->assertSee('berhasil diproses');

        // Langkah 6: Cek stok, riwayat transaksi, dan saldo berjalan poin member.
        $this->assertSame(9, $basket->fresh()->stock);
        $this->assertSame(11, $peciM->fresh()->stock);
        $this->assertSame(14, $walletPromo->fresh()->stock);
        $this->assertSame(17, $pouchReward->fresh()->stock);
        $this->assertSame(522, $ilham->fresh()->points_balance);
        $this->assertSame(522, (int) PointHistory::query()->where('member_id', $ilham->id)->sum('amount'));

        $this->logoutAllGuards();
        $this->actingAs($ilham->fresh(), 'member');

        Livewire::test(MemberTransactions::class)
            ->assertSee($cashTx->code)
            ->assertSee('Rp195.000')
            ->call('toggleDetail', $cashTx->id)
            ->assertSee('Keranjang Rotan Bele Bulat')
            ->assertSee('Peci Upia Karanji Gorontalo — Ukuran M');

        Livewire::test(MemberPoints::class)
            ->assertSeeInOrder([$voucher->code, $cashTx->code, DemoSeeder::INITIAL_LEDGER_NOTE])
            ->assertSee('522 poin')
            ->assertSee('-250 poin')
            ->assertSee('+292 poin')
            ->assertSee('+480 poin');

        // Langkah 7: Pemilik membuka dashboard & mengekspor kedua laporan Excel.
        $this->logoutAllGuards();
        $this->actingAs($owner, 'web');

        Livewire::test(OwnerDashboard::class)
            ->assertSee('Rp305.000')
            ->assertSee('Dompet Anyam Eceng Gondok')
            ->assertSee('Bros Kayu Hitam Sulam Karawo');

        $salesDownload = Livewire::test(SalesReport::class)
            ->assertSee('Rp305.000')
            ->assertSee('Rp195.000')
            ->assertSee('Rp110.000')
            ->call('exportExcel');
        $this->assertValidStyledXlsx($salesDownload->effects['download']['content'], expectedRows: 3);

        $redemptionDownload = Livewire::test(RedemptionReport::class)
            ->assertSee($voucher->code)
            ->assertSee('250')
            ->assertSee('Kasir 1')
            ->call('exportExcel');
        $this->assertValidStyledXlsx($redemptionDownload->effects['download']['content'], expectedRows: 2);

        // Langkah 8: Pemeriksaan jalur akses ditolak (DENIED).
        $this->logoutAllGuards();
        $this->actingAs($ilham->fresh(), 'member')->get('/pemilik')->assertForbidden();
        $this->actingAs($ilham->fresh(), 'member')->get('/kasir/transaksi')->assertForbidden();

        $this->logoutAllGuards();
        $this->actingAs($cashier, 'web')->get('/pemilik/laporan')->assertForbidden();

        $this->logoutAllGuards();
        $this->get('/pemilik')->assertRedirect('/login');
    }

    /**
     * @return array<string, int>
     */
    private function snapshotCounts(): array
    {
        return [
            'users' => User::query()->count(),
            'categories' => Category::query()->count(),
            'products' => Product::query()->count(),
            'variants' => ProductVariant::query()->count(),
            'members' => Member::query()->count(),
            'transactions' => Transaction::query()->count(),
            'point_histories' => PointHistory::query()->count(),
        ];
    }

    private function assertValidStyledXlsx(string $base64Content, int $expectedRows): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'uji_demo_') . '.xlsx';
        file_put_contents($tempFile, (string) base64_decode($base64Content, true));

        try {
            $sheet = IOFactory::load($tempFile)->getActiveSheet();
            $this->assertSame($expectedRows, $sheet->getHighestRow());
            $this->assertSame('B45309', $sheet->getStyle('A1')->getFill()->getStartColor()->getRGB());
        } finally {
            @unlink($tempFile);
        }
    }

    private function logoutAllGuards(): void
    {
        auth()->guard('web')->logout();
        auth()->guard('member')->logout();
    }
}
