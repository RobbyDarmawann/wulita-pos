<?php

namespace Tests\Feature\Loyalty;

use App\Actions\Loyalty\ProcessRedemption;
use App\Enums\Level;
use App\Enums\RedemptionStatus;
use App\Livewire\Cashier\RedemptionHistory;
use App\Livewire\Cashier\Redemptions as CashierRedemptions;
use App\Livewire\Management\Categories\Index as CategoriesIndex;
use App\Livewire\Management\Products\Index as ProductsIndex;
use App\Livewire\Member\Redemptions as MemberRedemptions;
use App\Livewire\Member\Vouchers as MemberVouchers;
use App\Models\Category;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redemption;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CashierRedemptionProcessTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_processes_voucher_deducting_points_and_stock_once_and_blocks_reprocess(): void
    {
        $cashier = User::factory()->kasir()->create();
        $owner = User::factory()->pemilik()->create();
        $member = Member::factory()->silver(15, 300)->create(['name' => 'Siti Aminah']);
        $product = Product::factory()->redeemable(120)->create([
            'name' => 'Tas Anyaman Pandan',
            'min_level' => Level::Silver,
            'stock' => 3,
        ]);
        $voucher = Redemption::factory()->create([
            'code' => 'WLT-TUKAR1',
            'member_id' => $member->id,
            'product_id' => $product->id,
            'points_spent' => 120,
        ]);

        $this->actingAs($cashier);

        Livewire::test(CashierRedemptions::class)
            ->set('voucherCodeInput', ' wlt-tukar1 ')
            ->call('lookupVoucher')
            ->assertHasNoErrors()
            ->assertSee('Siti Aminah')
            ->assertSee('Silver')
            ->assertSee('Tas Anyaman Pandan')
            ->assertSee('120 poin')
            ->assertSee('300 poin')
            ->call('processActiveRedemption')
            ->assertSee('berhasil diproses');

        $this->assertSame(180, $member->fresh()->points_balance);
        $this->assertSame(2, $product->fresh()->stock);

        $freshVoucher = $voucher->fresh();
        $this->assertSame(RedemptionStatus::Terpakai, $freshVoucher->status);
        $this->assertSame($cashier->id, $freshVoucher->user_id);
        $this->assertNotNull($freshVoucher->processed_at);

        $this->assertDatabaseHas('point_histories', [
            'member_id' => $member->id,
            'redemption_id' => $voucher->id,
            'amount' => -120,
            'description' => 'Tukar poin: Tas Anyaman Pandan',
        ]);

        Livewire::test(CashierRedemptions::class)
            ->set('voucherCodeInput', 'WLT-TUKAR1')
            ->call('lookupVoucher')
            ->assertHasErrors(['voucherCodeInput']);

        $this->actingAs($owner)
            ->get("/pemilik/member/{$member->id}")
            ->assertOk()
            ->assertSee('Tukar poin: Tas Anyaman Pandan')
            ->assertSee('-120 poin')
            ->assertSee('WLT-TUKAR1');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sudah pernah diproses');
        try {
            app(ProcessRedemption::class)->execute($voucher->id, $cashier);
        } finally {
            $this->assertSame(180, $member->fresh()->points_balance);
            $this->assertSame(2, $product->fresh()->stock);
            $this->assertSame(1, PointHistory::query()->count());
        }
    }

    public function test_cancelled_voucher_cannot_be_processed_by_cashier(): void
    {
        $cashier = User::factory()->kasir()->create();
        $member = Member::factory()->bronze(2, 200)->create();
        $product = Product::factory()->redeemable(80)->create(['stock' => 5]);
        $voucher = Redemption::factory()->cancelled()->create([
            'code' => 'WLT-BATAL1',
            'member_id' => $member->id,
            'product_id' => $product->id,
            'points_spent' => 80,
        ]);

        $this->actingAs($cashier);

        Livewire::test(CashierRedemptions::class)
            ->set('voucherCodeInput', 'WLT-BATAL1')
            ->call('lookupVoucher')
            ->assertHasErrors(['voucherCodeInput']);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sudah dibatalkan');
        try {
            app(ProcessRedemption::class)->execute($voucher->id, $cashier);
        } finally {
            $this->assertSame(200, $member->fresh()->points_balance);
            $this->assertSame(5, $product->fresh()->stock);
            $this->assertSame(0, PointHistory::query()->count());
        }
    }

    public function test_insufficient_balance_or_zero_stock_at_processing_time_is_rejected_without_side_effects(): void
    {
        $cashier = User::factory()->kasir()->create();
        $member = Member::factory()->bronze(3, 100)->create();
        $product = Product::factory()->redeemable(80)->create([
            'name' => 'Dompet Koin Anyam',
            'stock' => 5,
        ]);

        $voucherOne = Redemption::factory()->create([
            'code' => 'WLT-SATU01',
            'member_id' => $member->id,
            'product_id' => $product->id,
            'points_spent' => 80,
        ]);
        $voucherTwo = Redemption::factory()->create([
            'code' => 'WLT-DUA002',
            'member_id' => $member->id,
            'product_id' => $product->id,
            'points_spent' => 80,
        ]);

        $this->actingAs($cashier);
        app(ProcessRedemption::class)->execute($voucherOne->id, $cashier);

        $this->assertSame(20, $member->fresh()->points_balance);
        $this->assertSame(4, $product->fresh()->stock);

        Livewire::test(CashierRedemptions::class)
            ->set('voucherCodeInput', 'WLT-DUA002')
            ->call('lookupVoucher')
            ->call('processActiveRedemption')
            ->assertSee('Saldo poin member tidak mencukupi (tersisa 20 poin, butuh 80 poin).');

        $this->assertSame(RedemptionStatus::Menunggu, $voucherTwo->fresh()->status);
        $this->assertSame(20, $member->fresh()->points_balance);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, PointHistory::query()->count());

        $richMember = Member::factory()->bronze(3, 500)->create();
        $emptyProduct = Product::factory()->redeemable(80)->create(['name' => 'Piring Lidi', 'stock' => 0]);
        $voucherOutOfStock = Redemption::factory()->create([
            'code' => 'WLT-HABIS1',
            'member_id' => $richMember->id,
            'product_id' => $emptyProduct->id,
            'points_spent' => 80,
        ]);

        Livewire::test(CashierRedemptions::class)
            ->set('voucherCodeInput', 'WLT-HABIS1')
            ->call('lookupVoucher')
            ->call('processActiveRedemption')
            ->assertSee('Jumlah melebihi stok.');

        $this->assertSame(500, $richMember->fresh()->points_balance);
        $this->assertSame(RedemptionStatus::Menunggu, $voucherOutOfStock->fresh()->status);
    }

    public function test_cashier_direct_initiation_with_variant_and_cashier_scoped_history(): void
    {
        $cashierOne = User::factory()->kasir()->create();
        $cashierTwo = User::factory()->kasir()->create();
        $member = Member::factory()->gold(35, 400)->create([
            'name' => 'Hendra Wijaya',
            'phone' => '081288889999',
        ]);
        $product = Product::factory()->redeemable(150)->create([
            'name' => 'Songkok Gorontalo',
            'min_level' => Level::Gold,
            'stock' => 0,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Ukuran 7',
            'stock' => 2,
        ]);

        $otherRedemption = Redemption::factory()->processed($cashierTwo)->create(['code' => 'WLT-KSRDUA']);

        $this->actingAs($cashierOne);

        Livewire::test(CashierRedemptions::class)
            ->set('phoneInput', '081288889999')
            ->call('searchMember')
            ->assertSee('Hendra Wijaya')
            ->assertSee('Songkok Gorontalo')
            ->set("selectedVariants.{$product->id}", (string) $variant->id)
            ->call('initiateDirectRedemption', $product->id)
            ->assertSee('Konfirmasi Penukaran Poin')
            ->assertSee('Ukuran 7')
            ->call('processActiveRedemption')
            ->assertSee('berhasil diproses');

        $this->assertSame(250, $member->fresh()->points_balance);
        $this->assertSame(1, $variant->fresh()->stock);

        $ownRedemption = Redemption::query()->forCashier($cashierOne)->firstOrFail();

        $this->get('/kasir/riwayat-penukaran')
            ->assertOk()
            ->assertSee($ownRedemption->code)
            ->assertSee('Hendra Wijaya')
            ->assertSee('Songkok Gorontalo')
            ->assertDontSee($otherRedemption->code);
    }

    public function test_sensitive_searches_are_throttled_and_mass_assignment_and_product_delete_are_guarded(): void
    {
        $cashier = User::factory()->kasir()->create();
        $this->actingAs($cashier);

        $component = Livewire::test(CashierRedemptions::class);
        for ($i = 1; $i <= 30; $i++) {
            $component->set('voucherCodeInput', 'WLT-TIDAK0')->call('lookupVoucher');
        }
        $component->set('voucherCodeInput', 'WLT-TIDAK0')->call('lookupVoucher');
        $this->assertStringStartsWith(
            'Terlalu banyak pencarian voucher. Coba lagi dalam',
            $component->errors()->first('voucherCodeInput'),
        );

        $memberSearchComp = Livewire::test(CashierRedemptions::class);
        for ($i = 1; $i <= 30; $i++) {
            $memberSearchComp->set('phoneInput', '081200001111')->call('searchMember');
        }
        $memberSearchComp->set('phoneInput', '081200001111')->call('searchMember');
        $this->assertStringStartsWith(
            'Terlalu banyak pencarian member. Coba lagi dalam',
            $memberSearchComp->errors()->first('phoneInput'),
        );

        try {
            new Redemption([
                'code' => 'WLT-HACKED',
                'points_spent' => 1,
                'status' => 'terpakai',
            ]);
            $this->fail('Mass assignment seharusnya ditolak oleh MassAssignmentException.');
        } catch (MassAssignmentException) {
            $this->addToAssertionCount(1);
        }

        $category = Category::factory()->create(['name' => 'Kategori Hadiah']);
        $redeemedProduct = Product::factory()->redeemable(50)->create([
            'category_id' => $category->id,
            'name' => 'Kipas Anyam Hadiah',
        ]);
        Redemption::factory()->processed($cashier)->create(['product_id' => $redeemedProduct->id]);

        $this->actingAs(User::factory()->pemilik()->create());
        Livewire::test(ProductsIndex::class)
            ->call('confirmDelete', $redeemedProduct->id)
            ->call('delete')
            ->assertSee('sudah tercatat pada riwayat penukaran poin dan tidak dapat dihapus');
        Livewire::test(CategoriesIndex::class)
            ->call('confirmDelete', $category->id)
            ->call('delete')
            ->assertSee('memuat produk pada riwayat penukaran poin dan tidak dapat dihapus');
    }

    public function test_denied_access_and_history_query_economy(): void
    {
        $this->get('/member/penukaran')->assertRedirect('/member/login');
        $this->get('/member/voucher')->assertRedirect('/member/login');
        $this->get('/kasir/penukaran')->assertRedirect('/login');
        $this->get('/kasir/riwayat-penukaran')->assertRedirect('/login');

        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $inactiveCashier = User::factory()->kasir()->inactive()->create();
        $member = Member::factory()->create();

        $this->actingAs($owner)->get('/kasir/penukaran')->assertForbidden();
        $this->actingAs($owner)->get('/kasir/riwayat-penukaran')->assertForbidden();
        $this->actingAs($owner)->get('/member/penukaran')->assertForbidden();
        $this->actingAs($owner)->get('/member/voucher')->assertForbidden();
        $this->actingAs($owner);
        Livewire::test(CashierRedemptions::class)->assertForbidden();
        Livewire::test(RedemptionHistory::class)->assertForbidden();

        $this->actingAs($cashier)->get('/member/penukaran')->assertForbidden();
        $this->actingAs($cashier)->get('/member/voucher')->assertForbidden();
        $this->actingAs($cashier);
        Livewire::test(MemberRedemptions::class)->assertForbidden();
        Livewire::test(MemberVouchers::class)->assertForbidden();

        $this->actingAs($member, 'member')->get('/kasir/penukaran')->assertForbidden();
        $this->actingAs($member, 'member')->get('/kasir/riwayat-penukaran')->assertForbidden();
        $this->actingAs($member, 'member');
        Livewire::test(CashierRedemptions::class)->assertForbidden();
        Livewire::test(RedemptionHistory::class)->assertForbidden();

        $this->actingAs($inactiveCashier);
        Livewire::test(CashierRedemptions::class)->assertForbidden();

        auth('member')->logout();
        $product = Product::factory()->redeemable(50)->create();
        Redemption::factory()->count(5)->processed($cashier)->create([
            'member_id' => $member->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($cashier, 'web');
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/kasir/riwayat-penukaran')->assertOk();
        $fiveQueries = count(DB::getQueryLog());

        Redemption::factory()->count(45)->processed($cashier)->create([
            'member_id' => $member->id,
            'product_id' => $product->id,
        ]);

        DB::flushQueryLog();
        $this->get('/kasir/riwayat-penukaran')->assertOk();
        $fiftyQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($fiveQueries, $fiftyQueries);
    }
}
