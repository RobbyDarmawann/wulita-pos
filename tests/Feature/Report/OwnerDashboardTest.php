<?php

declare(strict_types=1);

namespace Tests\Feature\Report;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Livewire\Management\Dashboard;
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
use Livewire\Livewire;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_calculates_real_cards_and_seven_day_series_in_asia_makassar(): void
    {
        $this->travelTo(Carbon::parse('2026-11-18 10:30:00', 'Asia/Makassar'));

        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();

        $this->createSaleAt($cashier, 'TRX-20261118-0001', 125_000, '2026-11-18 00:10:00');
        $this->createSaleAt($cashier, 'TRX-20261118-0002', 75_000, '2026-11-18 09:45:00');
        $this->createSaleAt($cashier, 'TRX-20261117-0001', 90_000, '2026-11-17 23:55:00');
        $this->createSaleAt($cashier, 'TRX-20261103-0001', 310_000, '2026-11-03 14:00:00');
        $this->createSaleAt($cashier, 'TRX-20261031-0001', 999_000, '2026-10-31 23:59:00');

        Redemption::factory()->processed($cashier)->create([
            'processed_at' => Carbon::parse('2026-11-05 11:00:00', 'Asia/Makassar'),
        ]);
        Redemption::factory()->processed($cashier)->create([
            'processed_at' => Carbon::parse('2026-11-18 08:20:00', 'Asia/Makassar'),
        ]);
        Redemption::factory()->create();
        Redemption::factory()->cancelled()->create();
        Redemption::factory()->processed($cashier)->create([
            'processed_at' => Carbon::parse('2026-10-31 23:59:00', 'Asia/Makassar'),
        ]);

        $response = $this->actingAs($owner)->get('/pemilik');

        $response->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Rp200.000')
            ->assertSee('Rp600.000')
            ->assertSee('Rp90.000')
            ->assertDontSee('Rp999.000')
            ->assertSee("data-values='[0,0,0,0,0,90000,200000]'", false);

        Livewire::actingAs($owner)
            ->test(Dashboard::class)
            ->assertViewHas('metrics', function (array $metrics): bool {
                return $metrics['todayRevenue'] === 200_000
                    && $metrics['monthRevenue'] === 600_000
                    && $metrics['todayTransactions'] === 2
                    && $metrics['monthRedemptions'] === 2
                    && array_column($metrics['dailyRevenue'], 'revenue') === [0, 0, 0, 0, 0, 90_000, 200_000];
            });
    }

    public function test_dashboard_lists_low_stock_products_and_variants_and_top_five_products(): void
    {
        $this->travelTo(Carbon::parse('2026-11-20 13:00:00', 'Asia/Makassar'));

        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $category = Category::factory()->create();

        Product::factory()->for($category)->create(['name' => 'Gelang Habis', 'stock' => 0]);
        Product::factory()->for($category)->create(['name' => 'Tas Anyaman Tipis', 'stock' => 5]);
        Product::factory()->for($category)->create(['name' => 'Dompet Stok Aman', 'stock' => 6]);

        $variantProduct = Product::factory()->for($category)->create([
            'name' => 'Kipas Karawo',
            'stock' => 0,
        ]);
        ProductVariant::factory()->for($variantProduct)->create(['name' => 'Merah Bata', 'stock' => 3]);
        ProductVariant::factory()->for($variantProduct)->create(['name' => 'Hijau Daun', 'stock' => 8]);

        $salesRanking = [
            ['Rank Satu Karawo', 12, 240_000],
            ['Rank Dua Anyaman', 9, 180_000],
            ['Rank Tiga Manik', 7, 140_000],
            ['Rank Empat Songkok', 5, 100_000],
            ['Rank Lima Gantungan', 3, 60_000],
            ['Rank Enam Terkecil', 1, 20_000],
        ];

        $txThisMonth = $this->createSaleAt($cashier, 'TRX-20261120-0010', 740_000, '2026-11-20 09:00:00');
        foreach ($salesRanking as [$productName, $qty, $subtotal]) {
            $product = Product::factory()->for($category)->create(['name' => $productName, 'stock' => 20]);
            $this->attachItem($txThisMonth, $product, $productName, $qty, $subtotal);
        }

        $oldProduct = Product::factory()->for($category)->create(['name' => 'Laris Bulan Lalu', 'stock' => 20]);
        $txLastMonth = $this->createSaleAt($cashier, 'TRX-20261015-0001', 900_000, '2026-10-15 12:00:00');
        $this->attachItem($txLastMonth, $oldProduct, 'Laris Bulan Lalu', 50, 900_000);

        $this->actingAs($owner)
            ->get('/pemilik')
            ->assertOk()
            ->assertSee('Gelang Habis')
            ->assertSee('Tas Anyaman Tipis')
            ->assertSee('Kipas Karawo')
            ->assertSee('Varian: Merah Bata')
            ->assertDontSee('Dompet Stok Aman')
            ->assertDontSee('Varian: Hijau Daun')
            ->assertSeeInOrder([
                'Rank Satu Karawo',
                'Rank Dua Anyaman',
                'Rank Tiga Manik',
                'Rank Empat Songkok',
                'Rank Lima Gantungan',
            ])
            ->assertDontSee('Rank Enam Terkecil')
            ->assertDontSee('Laris Bulan Lalu');
    }

    public function test_dashboard_chart_module_is_loaded_only_on_owner_dashboard(): void
    {
        $this->withVite();
        $owner = User::factory()->pemilik()->create();

        $this->actingAs($owner)
            ->get('/pemilik')
            ->assertOk()
            ->assertSee('dashboard-chart', false)
            ->assertSee('data-dashboard-revenue-chart', false);

        $this->actingAs($owner)
            ->get('/pemilik/laporan')
            ->assertOk()
            ->assertDontSee('dashboard-chart', false);

        auth('web')->logout();

        $this->get('/login')->assertOk()->assertDontSee('dashboard-chart', false);
        $this->get('/')->assertOk()->assertDontSee('dashboard-chart', false);
    }

    public function test_non_owners_are_denied_from_owner_dashboard(): void
    {
        $this->get('/pemilik')->assertRedirect('/login');

        $cashier = User::factory()->kasir()->create();
        $this->actingAs($cashier)->get('/pemilik')->assertForbidden();
        Livewire::actingAs($cashier)->test(Dashboard::class)->assertForbidden();

        $inactiveOwner = User::factory()->pemilik()->inactive()->create();
        $this->actingAs($inactiveOwner)->get('/pemilik')->assertForbidden();
        Livewire::actingAs($inactiveOwner)->test(Dashboard::class)->assertForbidden();

        auth('web')->logout();
        $member = Member::factory()->create();
        $this->actingAs($member, 'member')->get('/pemilik')->assertForbidden();
    }

    public function test_dashboard_and_reports_render_longest_names_and_large_amounts_safely(): void
    {
        $this->travelTo(Carbon::parse('2026-11-22 10:00:00', 'Asia/Makassar'));

        $longProductName = 'Tas Anyaman Pandan Motif Karawo Gorontalo Edisi Koleksi Eksklusif Ukuran Jumbo';
        $longMemberName = 'Muhammad Abdurrahman Wahid Al-Gorontalo Putra Sulung Keluarga Besar';

        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $member = Member::factory()->create(['name' => $longMemberName]);
        $product = Product::factory()->for(Category::factory())->create([
            'name' => $longProductName,
            'stock' => 2,
        ]);

        $tx = $this->createSaleAt($cashier, 'TRX-20261122-9999', 125_750_000, '2026-11-22 09:30:00');
        $tx->member_id = $member->id;
        $tx->save();
        $this->attachItem($tx, $product, $longProductName, 5, 125_750_000);

        $this->actingAs($owner)
            ->get('/pemilik')
            ->assertOk()
            ->assertSee($longProductName)
            ->assertSee('Rp125.750.000');

        $this->actingAs($owner)
            ->get('/pemilik/laporan')
            ->assertOk()
            ->assertSee($longProductName)
            ->assertSee($longMemberName)
            ->assertSee('Rp125.750.000');
    }

    private function createSaleAt(User $cashier, string $code, int $total, string $witaDateTime): Transaction
    {
        $timestamp = Carbon::parse($witaDateTime, 'Asia/Makassar');
        $tx = new Transaction();
        $tx->code = $code;
        $tx->user_id = $cashier->id;
        $tx->subtotal = $total;
        $tx->total = $total;
        $tx->payment_method = PaymentMethod::Tunai;
        $tx->amount_paid = $total;
        $tx->change_amount = 0;
        $tx->points_earned = 0;
        $tx->status = TransactionStatus::Lunas;
        $tx->created_at = $timestamp;
        $tx->updated_at = $timestamp;
        $tx->save();

        return $tx;
    }

    private function attachItem(
        Transaction $tx,
        Product $product,
        string $snapshotName,
        int $qty,
        int $subtotal,
    ): void {
        $item = new TransactionItem();
        $item->transaction_id = $tx->id;
        $item->product_id = $product->id;
        $item->variant_id = null;
        $item->product_name = $snapshotName;
        $item->variant_name = null;
        $item->price = intdiv($subtotal, max($qty, 1));
        $item->qty = $qty;
        $item->subtotal = $subtotal;
        $item->save();
    }
}
