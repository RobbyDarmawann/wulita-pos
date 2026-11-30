<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Shift\OpenShift;
use App\Enums\PaymentMethod;
use App\Enums\RedemptionStatus;
use App\Enums\TransactionStatus;
use App\Livewire\Cashier\History as CashierHistory;
use App\Livewire\Cashier\ProductGrid;
use App\Livewire\Cashier\RedemptionHistory;
use App\Livewire\Management\Cashiers\Index as CashiersIndex;
use App\Livewire\Management\Categories\Index as CategoriesIndex;
use App\Livewire\Management\Dashboard as OwnerDashboard;
use App\Livewire\Management\Members\Index as MembersIndex;
use App\Livewire\Management\Products\Index as ProductsIndex;
use App\Livewire\Management\Reports\RedemptionReport;
use App\Livewire\Management\Reports\SalesReport;
use App\Livewire\Member\Catalog as MemberCatalog;
use App\Livewire\Member\Points as MemberPoints;
use App\Livewire\Member\Transactions as MemberTransactions;
use App\Livewire\PublicCatalog;
use App\Models\Category;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\Redemption;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class QueryScalingAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_and_master_list_pages_execute_identical_query_count_for_5_vs_50_rows(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $member = Member::factory()->create();
        app(OpenShift::class)->execute($cashier);

        $category = Category::factory()->create();
        Category::factory()->count(4)->create();
        Product::factory()->count(5)->create(['category_id' => $category->id]);
        Member::factory()->count(4)->create();
        User::factory()->count(5)->kasir()->create();

        $countsAt5 = $this->measureCatalogAndMasterLists($owner, $cashier, $member);

        Category::factory()->count(45)->create();
        Product::factory()->count(45)->create(['category_id' => $category->id]);
        Member::factory()->count(45)->create();
        User::factory()->count(45)->kasir()->create();

        $countsAt50 = $this->measureCatalogAndMasterLists($owner, $cashier, $member);

        $this->assertSame($countsAt5, $countsAt50);
    }

    public function test_transaction_redemption_and_report_lists_scale_without_n_plus_one_at_5_vs_50_rows(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $member = Member::factory()->create(['points_balance' => 5000]);
        $shift = app(OpenShift::class)->execute($cashier);
        $product = Product::factory()->create(['price' => 40_000]);

        $this->seedOperationalRows($cashier, $member, $product, $shift->id, 5, 1);
        $countsAt5 = $this->measureOperationalLists($owner, $cashier, $member);

        $this->seedOperationalRows($cashier, $member, $product, $shift->id, 45, 6);
        $countsAt50 = $this->measureOperationalLists($owner, $cashier, $member);

        $this->assertSame($countsAt5, $countsAt50);
    }

    /**
     * @return array<string, int>
     */
    private function measureCatalogAndMasterLists(User $owner, User $cashier, Member $member): array
    {
        auth('web')->logout();
        auth('member')->logout();
        $publicCount = $this->countQueries(fn () => Livewire::test(PublicCatalog::class));

        $this->actingAs($member, 'member');
        $memberCatalogCount = $this->countQueries(fn () => Livewire::test(MemberCatalog::class));
        auth('member')->logout();

        $this->actingAs($cashier, 'web');
        $cashierGridCount = $this->countQueries(fn () => Livewire::test(ProductGrid::class));

        $this->actingAs($owner, 'web');

        return [
            'public_catalog' => $publicCount,
            'member_catalog' => $memberCatalogCount,
            'cashier_grid' => $cashierGridCount,
            'owner_products' => $this->countQueries(fn () => Livewire::test(ProductsIndex::class)),
            'owner_categories' => $this->countQueries(fn () => Livewire::test(CategoriesIndex::class)),
            'owner_members' => $this->countQueries(fn () => Livewire::test(MembersIndex::class)),
            'owner_cashiers' => $this->countQueries(fn () => Livewire::test(CashiersIndex::class)),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function measureOperationalLists(User $owner, User $cashier, Member $member): array
    {
        auth('member')->logout();
        $this->actingAs($cashier, 'web');
        $cashierHistory = $this->countQueries(fn () => Livewire::test(CashierHistory::class));
        $cashierRedemptions = $this->countQueries(fn () => Livewire::test(RedemptionHistory::class));

        $this->actingAs($owner, 'web');
        $dashboard = $this->countQueries(fn () => Livewire::test(OwnerDashboard::class));
        $salesReport = $this->countQueries(fn () => Livewire::test(SalesReport::class));
        $redemptionReport = $this->countQueries(fn () => Livewire::test(RedemptionReport::class));

        auth('web')->logout();
        $this->actingAs($member, 'member');
        $memberTx = $this->countQueries(fn () => Livewire::test(MemberTransactions::class));
        $memberPoints = $this->countQueries(fn () => Livewire::test(MemberPoints::class));

        return [
            'cashier_history' => $cashierHistory,
            'cashier_redemption_history' => $cashierRedemptions,
            'owner_dashboard' => $dashboard,
            'sales_report' => $salesReport,
            'redemption_report' => $redemptionReport,
            'member_transactions' => $memberTx,
            'member_points' => $memberPoints,
        ];
    }

    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    }

    private function seedOperationalRows(
        User $cashier,
        Member $member,
        Product $product,
        int $shiftId,
        int $count,
        int $startSeq,
    ): void {
        for ($i = 0; $i < $count; $i++) {
            $seq = $startSeq + $i;
            $tx = new Transaction();
            $tx->forceFill([
                'code' => sprintf('TRX-20261130-%04d', $seq),
                'user_id' => $cashier->id,
                'shift_id' => $shiftId,
                'member_id' => $member->id,
                'subtotal' => 40_000,
                'total' => 40_000,
                'payment_method' => PaymentMethod::Qris,
                'amount_paid' => 40_000,
                'change_amount' => 0,
                'points_earned' => 40,
                'status' => TransactionStatus::Lunas,
            ])->save();

            (new TransactionItem())->forceFill([
                'transaction_id' => $tx->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'price' => 40_000,
                'qty' => 1,
                'subtotal' => 40_000,
            ])->save();

            $redemption = new Redemption();
            $redemption->forceFill([
                'code' => sprintf('WLT-%06d', $seq),
                'member_id' => $member->id,
                'product_id' => $product->id,
                'points_spent' => 50,
                'user_id' => $cashier->id,
                'status' => RedemptionStatus::Terpakai,
                'processed_at' => now(),
            ])->save();

            (new PointHistory())->forceFill([
                'member_id' => $member->id,
                'transaction_id' => $tx->id,
                'amount' => 40,
                'description' => 'Poin belanja #' . $seq,
            ])->save();
        }
    }
}
