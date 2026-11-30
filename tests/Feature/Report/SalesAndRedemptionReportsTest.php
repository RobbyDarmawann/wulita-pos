<?php

declare(strict_types=1);

namespace Tests\Feature\Report;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Livewire\Management\Reports\RedemptionReport;
use App\Livewire\Management\Reports\SalesReport;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redemption;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class SalesAndRedemptionReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_report_filters_dates_and_calculates_summary_and_method_breakdown(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 14:00:00', 'Asia/Makassar'));

        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create(['name' => 'Siti Kasir']);
        $member = Member::factory()->create(['name' => 'Ayu Pelanggan']);
        $product = Product::factory()->for(Category::factory())->create(['name' => 'Tas Karawo']);

        $txTunai = $this->seedSale($cashier, 'TRX-20261110-0001', 150_500, PaymentMethod::Tunai, '2026-11-10 10:00:00');
        $txTunai->member_id = $member->id;
        $txTunai->save();
        $this->seedItem($txTunai, $product, 'Tas Karawo', null, 2, 150_500);

        $txQris = $this->seedSale($cashier, 'TRX-20261112-0002', 85_000, PaymentMethod::Qris, '2026-11-12 16:30:00');
        $this->seedItem($txQris, $product, 'Tas Karawo', null, 1, 85_000);

        $txOutside = $this->seedSale(
            $cashier,
            'TRX-20261102-0099',
            400_000,
            PaymentMethod::Tunai,
            '2026-11-02 09:00:00',
        );
        $this->seedItem($txOutside, $product, 'Tas Karawo', null, 4, 400_000);

        Livewire::actingAs($owner)
            ->test(SalesReport::class)
            ->set('startDate', '2026-11-10')
            ->set('endDate', '2026-11-15')
            ->call('applyFilter')
            ->assertHasNoErrors()
            ->assertSee('TRX-20261110-0001')
            ->assertSee('TRX-20261112-0002')
            ->assertDontSee('TRX-20261102-0099')
            ->assertSee('Ayu Pelanggan')
            ->assertSee('Umum')
            ->assertSee('Rp235.500')
            ->assertSee('Rp150.500')
            ->assertSee('Rp85.000')
            ->assertViewHas('summary', fn (array $s): bool => $s['totalRevenue'] === 235_500
                && $s['transactionCount'] === 2
                && $s['totalItemsSold'] === 3
                && $s['tunaiCount'] === 1
                && $s['tunaiRevenue'] === 150_500
                && $s['qrisCount'] === 1
                && $s['qrisRevenue'] === 85_000);
    }

    public function test_report_date_filters_validate_with_indonesian_error_messages(): void
    {
        $owner = User::factory()->pemilik()->create();

        foreach ([SalesReport::class, RedemptionReport::class] as $componentClass) {
            Livewire::actingAs($owner)
                ->test($componentClass)
                ->set('startDate', '')
                ->set('endDate', '')
                ->call('applyFilter')
                ->assertHasErrors(['startDate' => 'required', 'endDate' => 'required'])
                ->assertSee('Tanggal mulai wajib diisi.')
                ->assertSee('Tanggal akhir wajib diisi.');

            Livewire::actingAs($owner)
                ->test($componentClass)
                ->set('startDate', '2026-11-20')
                ->set('endDate', '2026-11-10')
                ->call('applyFilter')
                ->assertHasErrors(['endDate' => 'after_or_equal'])
                ->assertSee('Tanggal akhir tidak boleh lebih awal dari tanggal mulai.');
        }
    }

    public function test_sales_and_redemption_reports_have_constant_query_count_for_5_vs_50_rows(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 12:00:00', 'Asia/Makassar'));

        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $product = Product::factory()->for(Category::factory())->redeemable(25)->create();

        for ($i = 1; $i <= 5; $i++) {
            $member = Member::factory()->create();
            $code = sprintf('TRX-20261120-%04d', $i);
            $tx = $this->seedSale($cashier, $code, 50_000, PaymentMethod::Tunai, '2026-11-20 10:00:00');
            $tx->member_id = $member->id;
            $tx->save();
            $this->seedItem($tx, $product, $product->name, null, 1, 50_000);

            Redemption::factory()->processed($cashier)->create([
                'member_id' => $member->id,
                'product_id' => $product->id,
                'processed_at' => Carbon::parse('2026-11-20 11:00:00', 'Asia/Makassar'),
            ]);
        }

        $salesQueriesFor5 = $this->countQueriesOnGet($owner, '/pemilik/laporan');
        $redemptionQueriesFor5 = $this->countQueriesOnGet($owner, '/pemilik/laporan-penukaran');

        for ($i = 6; $i <= 50; $i++) {
            $member = Member::factory()->create();
            $code = sprintf('TRX-20261120-%04d', $i);
            $tx = $this->seedSale($cashier, $code, 50_000, PaymentMethod::Qris, '2026-11-20 10:00:00');
            $tx->member_id = $member->id;
            $tx->save();
            $this->seedItem($tx, $product, $product->name, null, 1, 50_000);

            Redemption::factory()->processed($cashier)->create([
                'member_id' => $member->id,
                'product_id' => $product->id,
                'processed_at' => Carbon::parse('2026-11-20 11:00:00', 'Asia/Makassar'),
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $salesResponse = $this->actingAs($owner)->get('/pemilik/laporan');
        $salesQueriesFor50 = count(DB::getQueryLog());
        DB::disableQueryLog();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $redemptionResponse = $this->actingAs($owner)->get('/pemilik/laporan-penukaran');
        $redemptionQueriesFor50 = count(DB::getQueryLog());
        DB::disableQueryLog();

        $salesResponse->assertOk()->assertSee('Menampilkan 1–15 dari 50 data');
        $redemptionResponse->assertOk()->assertSee('Menampilkan 1–15 dari 50 data');
        $this->assertSame($salesQueriesFor5, $salesQueriesFor50);
        $this->assertSame($redemptionQueriesFor5, $redemptionQueriesFor50);
    }

    public function test_both_excel_exports_match_filter_keep_numbers_numeric_and_neutralize_formulas(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 15:00:00', 'Asia/Makassar'));

        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create(['name' => '-1+1']);
        $member = Member::factory()->create(['name' => '+1+1']);
        $formulaProduct = Product::factory()->for(Category::factory())->redeemable(45)->create([
            'name' => '=1+1',
        ]);
        $variant = ProductVariant::factory()->for($formulaProduct)->create(['name' => '@SUM(A1:A2)']);

        $inRangeTx = $this->seedSale(
            $cashier,
            'TRX-20261115-0001',
            150_500,
            PaymentMethod::Tunai,
            '2026-11-15 09:30:00',
        );
        $inRangeTx->member_id = $member->id;
        $inRangeTx->save();
        $this->seedItem($inRangeTx, $formulaProduct, '=1+1', null, 2, 150_500);

        $outOfRangeTx = $this->seedSale(
            $cashier,
            'TRX-20261101-0099',
            99_000,
            PaymentMethod::Qris,
            '2026-11-01 09:00:00',
        );
        $this->seedItem($outOfRangeTx, $formulaProduct, '=1+1', null, 1, 99_000);

        Redemption::factory()->processed($cashier)->create([
            'code' => 'WLT-INRANGE1',
            'member_id' => $member->id,
            'product_id' => $formulaProduct->id,
            'variant_id' => $variant->id,
            'points_spent' => 45,
            'processed_at' => Carbon::parse('2026-11-15 11:00:00', 'Asia/Makassar'),
        ]);
        Redemption::factory()->processed($cashier)->create([
            'code' => 'WLT-OUTOLD01',
            'member_id' => $member->id,
            'product_id' => $formulaProduct->id,
            'points_spent' => 45,
            'processed_at' => Carbon::parse('2026-11-01 11:00:00', 'Asia/Makassar'),
        ]);
        Redemption::factory()->create([
            'code' => 'WLT-PENDING1',
            'member_id' => $member->id,
            'product_id' => $formulaProduct->id,
        ]);

        $salesComponent = Livewire::actingAs($owner)
            ->test(SalesReport::class)
            ->set('startDate', '2026-11-10')
            ->set('endDate', '2026-11-20')
            ->call('applyFilter')
            ->call('exportExcel')
            ->assertFileDownloaded('laporan-penjualan-2026-11-10-sd-2026-11-20.xlsx');

        $salesSheet = $this->loadDownloadedSheet($salesComponent->effects['download']['content']);

        $this->assertSame(2, $salesSheet->getHighestRow());
        $this->assertSame('TRX-20261115-0001', $salesSheet->getCell('A2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $salesSheet->getCell('C2')->getDataType());
        $this->assertSame('-1+1', $salesSheet->getCell('C2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $salesSheet->getCell('D2')->getDataType());
        $this->assertSame('+1+1', $salesSheet->getCell('D2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $salesSheet->getCell('E2')->getDataType());
        $this->assertSame('=1+1 (x2)', $salesSheet->getCell('E2')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $salesSheet->getCell('F2')->getDataType());
        $this->assertSame(2, $salesSheet->getCell('F2')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $salesSheet->getCell('H2')->getDataType());
        $this->assertSame(150_500, $salesSheet->getCell('H2')->getValue());
        $this->assertSame('#,##0', $salesSheet->getStyle('H2')->getNumberFormat()->getFormatCode());
        $this->assertReportTableStyles($salesSheet, 'H');

        $redemptionComponent = Livewire::actingAs($owner)
            ->test(RedemptionReport::class)
            ->set('startDate', '2026-11-10')
            ->set('endDate', '2026-11-20')
            ->call('applyFilter')
            ->call('exportExcel')
            ->assertFileDownloaded('laporan-penukaran-2026-11-10-sd-2026-11-20.xlsx');

        $redemptionSheet = $this->loadDownloadedSheet($redemptionComponent->effects['download']['content']);

        $this->assertSame(2, $redemptionSheet->getHighestRow());
        $this->assertSame('WLT-INRANGE1', $redemptionSheet->getCell('A2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $redemptionSheet->getCell('C2')->getDataType());
        $this->assertSame('+1+1', $redemptionSheet->getCell('C2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $redemptionSheet->getCell('D2')->getDataType());
        $this->assertSame('=1+1 — @SUM(A1:A2)', $redemptionSheet->getCell('D2')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $redemptionSheet->getCell('E2')->getDataType());
        $this->assertSame(45, $redemptionSheet->getCell('E2')->getValue());
        $this->assertSame('#,##0', $redemptionSheet->getStyle('E2')->getNumberFormat()->getFormatCode());
        $this->assertSame(DataType::TYPE_STRING, $redemptionSheet->getCell('F2')->getDataType());
        $this->assertSame('-1+1', $redemptionSheet->getCell('F2')->getValue());
        $this->assertReportTableStyles($redemptionSheet, 'F');
    }

    public function test_empty_date_range_excel_export_still_renders_styled_header_row(): void
    {
        $owner = User::factory()->pemilik()->create();

        $emptyExport = Livewire::actingAs($owner)
            ->test(SalesReport::class)
            ->set('startDate', '2025-01-01')
            ->set('endDate', '2025-01-02')
            ->call('applyFilter')
            ->call('exportExcel');

        $sheet = $this->loadDownloadedSheet($emptyExport->effects['download']['content']);
        $this->assertSame(1, $sheet->getHighestRow());
        $this->assertHeaderCellStyled($sheet, 'A1');
        $this->assertHeaderCellStyled($sheet, 'H1');
    }

    public function test_non_owners_are_forbidden_from_reports_and_excel_exports(): void
    {
        $this->get('/pemilik/laporan')->assertRedirect('/login');
        $this->get('/pemilik/laporan-penukaran')->assertRedirect('/login');

        $cashier = User::factory()->kasir()->create();
        $this->actingAs($cashier)->get('/pemilik/laporan')->assertForbidden();
        $this->actingAs($cashier)->get('/pemilik/laporan-penukaran')->assertForbidden();
        Livewire::actingAs($cashier)->test(SalesReport::class)->assertForbidden();
        Livewire::actingAs($cashier)->test(RedemptionReport::class)->assertForbidden();

        $inactiveOwner = User::factory()->pemilik()->inactive()->create();
        Livewire::actingAs($inactiveOwner)->test(SalesReport::class)->assertForbidden();
        Livewire::actingAs($inactiveOwner)->test(RedemptionReport::class)->assertForbidden();

        auth('web')->logout();
        $member = Member::factory()->create();
        $this->actingAs($member, 'member')->get('/pemilik/laporan')->assertForbidden();
        $this->actingAs($member, 'member')->get('/pemilik/laporan-penukaran')->assertForbidden();
    }

    private function assertReportTableStyles(Worksheet $sheet, string $lastCol): void
    {
        $this->assertHeaderCellStyled($sheet, 'A1');
        $this->assertHeaderCellStyled($sheet, $lastCol . '1');

        foreach (['A2', $lastCol . '2'] as $dataCoord) {
            $dataStyle = $sheet->getStyle($dataCoord);
            $this->assertSame(Fill::FILL_SOLID, $dataStyle->getFill()->getFillType());
            $this->assertSame('FFFFFF', strtoupper($dataStyle->getFill()->getStartColor()->getRGB()));
            $this->assertFalse($dataStyle->getFont()->getBold());
            $this->assertSame('2D241E', strtoupper($dataStyle->getFont()->getColor()->getRGB()));
            $this->assertAllFourBordersThin($sheet, $dataCoord);
        }

        $this->assertGreaterThan(0, $sheet->getColumnDimension('A')->getWidth());
        $this->assertGreaterThan(0, $sheet->getColumnDimension($lastCol)->getWidth());
    }

    private function assertHeaderCellStyled(Worksheet $sheet, string $coordinate): void
    {
        $style = $sheet->getStyle($coordinate);
        $this->assertSame(Fill::FILL_SOLID, $style->getFill()->getFillType());
        $this->assertSame('B45309', strtoupper($style->getFill()->getStartColor()->getRGB()));
        $this->assertTrue($style->getFont()->getBold());
        $this->assertSame('FFFFFF', strtoupper($style->getFont()->getColor()->getRGB()));
        $this->assertSame(Alignment::HORIZONTAL_CENTER, $style->getAlignment()->getHorizontal());
        $this->assertSame(Alignment::VERTICAL_CENTER, $style->getAlignment()->getVertical());
        $this->assertAllFourBordersThin($sheet, $coordinate);
    }

    private function assertAllFourBordersThin(Worksheet $sheet, string $coordinate): void
    {
        $borders = $sheet->getStyle($coordinate)->getBorders();
        $this->assertSame(Border::BORDER_THIN, $borders->getTop()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $borders->getBottom()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $borders->getLeft()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $borders->getRight()->getBorderStyle());
    }

    private function loadDownloadedSheet(string $base64Content): Worksheet
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'wulita_xlsx_') . '.xlsx';
        file_put_contents($tempFile, (string) base64_decode($base64Content, true));

        try {
            return IOFactory::load($tempFile)->getActiveSheet();
        } finally {
            @unlink($tempFile);
            @unlink(substr($tempFile, 0, -5));
        }
    }

    private function countQueriesOnGet(User $owner, string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($owner)->get($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    private function seedSale(
        User $cashier,
        string $code,
        int $total,
        PaymentMethod $method,
        string $witaDateTime,
    ): Transaction {
        $timestamp = Carbon::parse($witaDateTime, 'Asia/Makassar');
        $tx = new Transaction();
        $tx->code = $code;
        $tx->user_id = $cashier->id;
        $tx->subtotal = $total;
        $tx->total = $total;
        $tx->payment_method = $method;
        $tx->amount_paid = $total;
        $tx->change_amount = 0;
        $tx->points_earned = 0;
        $tx->status = TransactionStatus::Lunas;
        $tx->created_at = $timestamp;
        $tx->updated_at = $timestamp;
        $tx->save();

        return $tx;
    }

    private function seedItem(
        Transaction $tx,
        Product $product,
        string $productName,
        ?string $variantName,
        int $qty,
        int $subtotal,
    ): void {
        $item = new TransactionItem();
        $item->transaction_id = $tx->id;
        $item->product_id = $product->id;
        $item->variant_id = null;
        $item->product_name = $productName;
        $item->variant_name = $variantName;
        $item->price = intdiv($subtotal, max($qty, 1));
        $item->qty = $qty;
        $item->subtotal = $subtotal;
        $item->save();
    }
}
