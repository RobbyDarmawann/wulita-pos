<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Report\BuildOwnerDashboardMetrics;
use App\Actions\Report\ResolveReportDateRange;
use App\Enums\Level;
use App\Enums\RedemptionStatus;
use App\Exports\RedemptionReportExport;
use App\Exports\SalesReportExport;
use App\Models\Category;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redemption;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOperationalSeeder;
use Database\Seeders\Support\DemoConsistencyVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoOperationalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_refuses_to_run_outside_local_environment(): void
    {
        try {
            $this->app->make(DemoOperationalSeeder::class)->run();
            $this->fail('DemoOperationalSeeder seharusnya menolak berjalan di luar lingkungan lokal.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('lingkungan lokal', $exception->getMessage());
        }

        $this->assertSame(0, Member::query()->count());
        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_seeder_rolls_back_entire_transaction_when_consistency_verifier_fails(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $failingVerifier = new class () extends DemoConsistencyVerifier {
            public function verifyAndSummarize(array $demoPhones): array
            {
                throw new RuntimeException('Kegagalan konsistensi buatan untuk uji rollback K8.');
            }
        };
        $this->app->instance(DemoConsistencyVerifier::class, $failingVerifier);

        try {
            $this->app->make(DemoOperationalSeeder::class)->run();
            $this->fail('Transaksi seeder seharusnya gagal ketika pemeriksa konsistensi melempar galat.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('uji rollback K8', $exception->getMessage());
        }

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, Member::query()->count());
        $this->assertSame(0, Shift::query()->count());
        $this->assertSame(0, Transaction::query()->count());
        $this->assertSame(0, Redemption::query()->count());
    }

    public function test_seeder_creates_consistent_chronological_data_and_second_run_is_noop(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->artisan('db:seed', ['--class' => DemoOperationalSeeder::class])->assertExitCode(0);

        $kasir1 = User::query()->where('username', 'kasir1')->firstOrFail();
        $kasir2 = User::query()->where('username', 'kasir2')->firstOrFail();
        $this->assertTrue(Hash::check('password', $kasir2->password));
        $this->assertTrue(Shift::query()->openFor($kasir1)->exists());

        $now = CarbonImmutable::now('Asia/Makassar');
        $todayTxCount = Transaction::query()
            ->whereBetween('created_at', [$now->startOfDay(), $now->endOfDay()])
            ->count();
        $monthTxCount = Transaction::query()
            ->whereBetween('created_at', [$now->startOfMonth(), $now->endOfMonth()])
            ->count();
        $this->assertGreaterThan(0, $todayTxCount);
        $this->assertGreaterThan(0, $monthTxCount);

        $members = Member::query()->whereIn('phone', DemoOperationalSeeder::DEMO_PHONES)->get();
        $this->assertCount(6, $members);
        $levels = $members->pluck('level')->unique()->values()->all();
        $this->assertContains(Level::Gold, $levels);
        $this->assertContains(Level::Silver, $levels);
        $this->assertContains(Level::Bronze, $levels);

        foreach ($members as $member) {
            $this->assertGreaterThanOrEqual(0, $member->points_balance);
            $ledgerSum = (int) PointHistory::query()->where('member_id', $member->id)->sum('amount');
            $this->assertSame($ledgerSum, $member->points_balance);
            $txCount = Transaction::query()->where('member_id', $member->id)->count();
            $this->assertSame($txCount, $member->total_transactions);
            $this->assertSame(Level::fromTransactions($member->total_transactions), $member->level);
        }

        $this->assertFalse(Product::query()->where('stock', '<', 0)->exists());
        $this->assertFalse(ProductVariant::query()->where('stock', '<', 0)->exists());

        $processed = Redemption::query()->where('status', RedemptionStatus::Terpakai)->get();
        $this->assertCount(8, $processed);
        foreach ($processed as $redemption) {
            $this->assertNotNull($redemption->user_id);
            $this->assertNotNull($redemption->processed_at);
            $ledger = PointHistory::query()->where('redemption_id', $redemption->id)->first();
            $this->assertNotNull($ledger);
            $this->assertSame(-$redemption->points_spent, $ledger->amount);
            $this->assertStringStartsWith('Tukar poin: ', $ledger->description);
        }
        $this->assertSame(3, Redemption::query()->where('status', RedemptionStatus::Menunggu)->count());
        $this->assertSame(1, Redemption::query()->where('status', RedemptionStatus::Dibatalkan)->count());

        $metrics = app(BuildOwnerDashboardMetrics::class)->execute($now);
        $this->assertGreaterThan(0, $metrics['todayRevenue']);
        $this->assertGreaterThan(0, $metrics['monthRevenue']);
        $this->assertNotEmpty($metrics['lowStockItems']);
        $this->assertCount(5, $metrics['topProducts']);

        [$rangeStart, $rangeEnd] = app(ResolveReportDateRange::class)->execute(
            $now->subDays(20)->toDateString(),
            $now->toDateString(),
        );
        $this->assertGreaterThan(0, (new SalesReportExport($rangeStart, $rangeEnd))->collection()->count());
        $this->assertSame(8, (new RedemptionReportExport($rangeStart, $rangeEnd))->collection()->count());

        $snapshotBefore = $this->tableCounts();
        $this->artisan('db:seed', ['--class' => DemoOperationalSeeder::class])->assertExitCode(0);
        $this->assertSame($snapshotBefore, $this->tableCounts());
    }

    /**
     * @return array<string, int>
     */
    private function tableCounts(): array
    {
        return [
            'users' => User::query()->count(),
            'categories' => Category::query()->count(),
            'products' => Product::query()->count(),
            'variants' => ProductVariant::query()->count(),
            'members' => Member::query()->count(),
            'shifts' => Shift::query()->count(),
            'transactions' => Transaction::query()->count(),
            'items' => TransactionItem::query()->count(),
            'point_histories' => PointHistory::query()->count(),
            'redemptions' => Redemption::query()->count(),
        ];
    }
}
