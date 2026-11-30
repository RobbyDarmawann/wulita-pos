<?php

namespace Tests\Feature\Member;

use App\Actions\Loyalty\CancelRedemption;
use App\Actions\Loyalty\CreateRedemption;
use App\Actions\Loyalty\ProcessRedemption;
use App\Actions\Member\BuildMemberPointLedger;
use App\Actions\Sale\CheckoutSale;
use App\Actions\Shift\OpenShift;
use App\Enums\Level;
use App\Enums\PaymentMethod;
use App\Livewire\Management\Members\PointHistory as OwnerMemberPointHistory;
use App\Livewire\Member\Points as MemberPoints;
use App\Livewire\Member\Transactions as MemberTransactions;
use App\Models\Category;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class MemberHistoryAndHomeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Paginator::currentPageResolver(fn () => 1);
        parent::tearDown();
    }

    public function test_member_sees_only_own_transactions_matching_cashier_and_snapshot_items(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $category = Category::factory()->create();
        $bag = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Tas Karawo Asli',
            'price' => 75000,
            'stock' => 20,
        ]);
        $bracelet = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Gelang Manik',
            'price' => 35000,
            'stock' => 0,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $bracelet->id,
            'name' => 'Biru Laut',
            'price' => 40000,
            'stock' => 15,
        ]);

        $memberA = Member::factory()->bronze(transactions: 0, points: 0)->create();
        $memberB = Member::factory()->bronze(transactions: 0, points: 0)->create();
        $checkout = app(CheckoutSale::class);

        $txMemberA = $checkout->execute(
            $cashier,
            [
                ['product_id' => $bag->id, 'variant_id' => null, 'qty' => 2],
                ['product_id' => $bracelet->id, 'variant_id' => $variant->id, 'qty' => 1],
            ],
            PaymentMethod::Tunai,
            200000,
            $memberA,
            'tok-member-a-1',
        );
        $txMemberB = $checkout->execute(
            $cashier,
            [['product_id' => $bag->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $memberB,
            'tok-member-b-1',
        );
        $txAnonymous = $checkout->execute(
            $cashier,
            [['product_id' => $bag->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            'tok-anon-1',
        );

        // Ubah nama & harga produk master sesudah transaksi untuk membuktikan snapshot item terjaga.
        $bag->update(['name' => 'Tas Karawo Nama Baru', 'price' => 99000]);
        $variant->update(['name' => 'Hijau Daun', 'price' => 55000]);

        $this->assertSame(190000, $txMemberA->total);
        $this->assertSame(190, $txMemberA->points_earned);

        $this->actingAs($memberA, 'member')
            ->get('/member/transaksi?member_id=' . $memberB->id)
            ->assertOk()
            ->assertSee($txMemberA->code)
            ->assertSee('Rp190.000')
            ->assertSee('+190 poin')
            ->assertDontSee($txMemberB->code)
            ->assertDontSee($txAnonymous->code);

        $this->actingAs($memberA, 'member');
        Livewire::test(MemberTransactions::class)
            ->call('toggleDetail', $txMemberA->id)
            ->assertSet('expandedTransactionId', $txMemberA->id)
            ->assertSee('Tas Karawo Asli')
            ->assertSee('Rp75.000')
            ->assertSee('Rp150.000')
            ->assertSee('Gelang Manik — Biru Laut')
            ->assertSee('Rp40.000')
            ->assertDontSee('Tas Karawo Nama Baru')
            ->assertDontSee('Hijau Daun')
            ->call('toggleDetail', $txMemberA->id)
            ->assertSet('expandedTransactionId', null);
    }

    public function test_member_cannot_inspect_other_or_anonymous_transaction_and_invalid_id_fails_validation(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $product = Product::factory()->create(['price' => 50000, 'stock' => 20]);
        $memberA = Member::factory()->create();
        $memberB = Member::factory()->create();
        $checkout = app(CheckoutSale::class);

        $txOther = $checkout->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $memberB,
            'tok-other-tx',
        );
        $txAnon = $checkout->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            'tok-anon-tx',
        );

        $this->actingAs($memberA, 'member');

        Livewire::test(MemberTransactions::class)
            ->call('toggleDetail', $txOther->id)
            ->assertForbidden();

        Livewire::test(MemberTransactions::class)
            ->call('toggleDetail', $txAnon->id)
            ->assertForbidden();

        Livewire::test(MemberTransactions::class)
            ->call('toggleDetail', 0)
            ->assertHasErrors(['transactionId'])
            ->assertSee('Transaksi yang dipilih tidak ditemukan.');

        Livewire::test(MemberTransactions::class)
            ->call('toggleDetail', 999999)
            ->assertHasErrors(['transactionId'])
            ->assertSee('Transaksi yang dipilih tidak ditemukan.');
    }

    public function test_member_point_history_orders_newest_first_with_verifiable_running_balance(): void
    {
        $cashier = User::factory()->kasir()->create();
        $owner = User::factory()->pemilik()->create();
        app(OpenShift::class)->execute($cashier);

        $saleProduct = Product::factory()->create(['price' => 10000, 'stock' => 50]);
        $rewardProduct = Product::factory()->create([
            'name' => 'Gantungan Kunci Karawo',
            'price' => 35000,
            'stock' => 10,
            'is_redeemable' => true,
            'point_price' => 35,
            'min_level' => Level::Bronze,
        ]);

        $memberA = Member::factory()->bronze(transactions: 0, points: 0)->create();
        $memberB = Member::factory()->bronze(transactions: 0, points: 0)->create();
        $checkout = app(CheckoutSale::class);

        Carbon::setTestNow('2026-11-20 10:00:00');
        $tx1 = $checkout->execute(
            $cashier,
            [['product_id' => $saleProduct->id, 'variant_id' => null, 'qty' => 5]],
            PaymentMethod::Qris,
            null,
            $memberA,
            'tok-pt-1',
        );

        Carbon::setTestNow('2026-11-21 11:00:00');
        $tx2 = $checkout->execute(
            $cashier,
            [['product_id' => $saleProduct->id, 'variant_id' => null, 'qty' => 8]],
            PaymentMethod::Qris,
            null,
            $memberA,
            'tok-pt-2',
        );

        Carbon::setTestNow('2026-11-22 12:00:00');
        $voucher = app(CreateRedemption::class)->execute($memberA->fresh(), $rewardProduct->id);
        $processed = app(ProcessRedemption::class)->execute($voucher->id, $cashier);

        Carbon::setTestNow('2026-11-23 13:00:00');
        $tx3 = $checkout->execute(
            $cashier,
            [['product_id' => $saleProduct->id, 'variant_id' => null, 'qty' => 4]],
            PaymentMethod::Qris,
            null,
            $memberA->fresh(),
            'tok-pt-3',
        );
        $txOther = $checkout->execute(
            $cashier,
            [['product_id' => $saleProduct->id, 'variant_id' => null, 'qty' => 9]],
            PaymentMethod::Qris,
            null,
            $memberB,
            'tok-pt-other',
        );

        $memberA->refresh();
        $this->assertSame(135, $memberA->points_balance);

        // Verifikasi saldo berjalan per baris melintasi halaman 1 dan halaman 2 (perPage = 2).
        $ledgerAction = app(BuildMemberPointLedger::class);
        Paginator::currentPageResolver(fn () => 1);
        $pageOne = $ledgerAction->execute($memberA, 2);
        $this->assertSame([135, 95], array_values($pageOne['runningBalances']));

        Paginator::currentPageResolver(fn () => 2);
        $pageTwo = $ledgerAction->execute($memberA, 2);
        $this->assertSame([130, 50], array_values($pageTwo['runningBalances']));
        Paginator::currentPageResolver(fn () => 1);

        $this->actingAs($memberA, 'member')
            ->get('/member/poin')
            ->assertOk()
            ->assertSee('135 poin')
            ->assertSeeInOrder([$tx3->code, $processed->code, $tx2->code, $tx1->code])
            ->assertSee('+40 poin')
            ->assertSee('-35 poin')
            ->assertSee('+80 poin')
            ->assertSee('+50 poin')
            ->assertDontSee($txOther->code);

        // Pastikan angka pada halaman member cocok dengan riwayat poin di sisi pemilik.
        Auth::guard('member')->logout();
        $this->actingAs($owner, 'web')
            ->get('/pemilik/member/' . $memberA->id)
            ->assertOk()
            ->assertSee('135 poin')
            ->assertSeeInOrder([$tx3->code, $processed->code, $tx2->code, $tx1->code]);
    }

    public function test_enhanced_member_home_renders_exact_4a_level_colors_and_own_waiting_vouchers(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $reward = Product::factory()->create([
            'name' => 'Dompet Tenun Hadiah',
            'price' => 60000,
            'stock' => 10,
            'is_redeemable' => true,
            'point_price' => 50,
            'min_level' => Level::Bronze,
        ]);

        $bronze = Member::factory()->bronze(transactions: 4, points: 250)->create();
        $silver = Member::factory()->silver(transactions: 14, points: 300)->create();
        $gold = Member::factory()->gold(transactions: 33, points: 900)->create();

        $createVoucher = app(CreateRedemption::class);
        $waitingOwn = $createVoucher->execute($bronze, $reward->id);
        $usedOwn = $createVoucher->execute($bronze, $reward->id);
        app(ProcessRedemption::class)->execute($usedOwn->id, $cashier);
        $cancelledOwn = $createVoucher->execute($bronze->fresh(), $reward->id);
        app(CancelRedemption::class)->execute($cancelledOwn->id, $bronze->fresh());
        $waitingOther = $createVoucher->execute($silver, $reward->id);

        $this->actingAs($bronze->fresh(), 'member')
            ->get('/member')
            ->assertOk()
            ->assertSee('border-wulita-primary bg-wulita-primary-soft text-wulita-primary', false)
            ->assertSee('200 poin')
            ->assertSee('4 transaksi — kurang 7 transaksi menuju Silver')
            ->assertSee('Voucher Menunggu (1)')
            ->assertSee($waitingOwn->code)
            ->assertSee('Dompet Tenun Hadiah')
            ->assertSee(route('member.penukaran'), false)
            ->assertDontSee($usedOwn->code)
            ->assertDontSee($cancelledOwn->code)
            ->assertDontSee($waitingOther->code);

        $this->actingAs($silver, 'member')
            ->get('/member')
            ->assertOk()
            ->assertSee('border-wulita-text-secondary bg-wulita-silver-soft text-wulita-text-secondary', false);

        $this->actingAs($gold, 'member')
            ->get('/member')
            ->assertOk()
            ->assertSee('border-wulita-warning bg-wulita-primary-soft text-wulita-primary-active', false);
    }

    public function test_cross_role_and_cross_member_access_is_denied_everywhere(): void
    {
        $memberA = Member::factory()->create();
        $memberB = Member::factory()->create();
        $cashier = User::factory()->kasir()->create();
        $owner = User::factory()->pemilik()->create();

        // Tamu dialihkan ke /login saat mencoba membuka halaman riwayat member.
        $this->get('/member/transaksi')->assertRedirect('/login');
        $this->get('/member/poin')->assertRedirect('/login');

        // Member ditolak dari seluruh halaman member lain di area pemilik, area kasir, dan laporan pemilik.
        $forbiddenForMember = [
            '/pemilik',
            '/pemilik/member',
            '/pemilik/member/' . $memberA->id,
            '/pemilik/member/' . $memberB->id,
            '/pemilik/laporan',
            '/pemilik/laporan-penukaran',
            '/kasir',
            '/kasir/transaksi',
            '/kasir/penukaran',
            '/kasir/riwayat',
            '/kasir/riwayat-penukaran',
        ];

        foreach ($forbiddenForMember as $url) {
            $this->actingAs($memberA, 'member')->get($url)->assertForbidden();
        }

        $this->actingAs($memberA, 'member');
        Livewire::test(OwnerMemberPointHistory::class, ['member' => $memberB])->assertForbidden();

        // Kasir dan pemilik ditolak dari halaman dan komponen riwayat area member.
        foreach ([$cashier, $owner] as $staff) {
            $this->actingAs($staff, 'web');
            $this->get('/member/transaksi')->assertForbidden();
            $this->get('/member/poin')->assertForbidden();

            Livewire::test(MemberTransactions::class)->assertForbidden();
            Livewire::test(MemberPoints::class)->assertForbidden();
        }
    }

    public function test_member_history_queries_do_not_grow_between_five_and_fifty_rows(): void
    {
        $member = Member::factory()->create(['points_balance' => 500]);
        $cashier = User::factory()->kasir()->create();

        Transaction::factory()->count(5)->create(['user_id' => $cashier->id, 'member_id' => $member->id]);
        PointHistory::factory()->count(5)->create(['member_id' => $member->id, 'amount' => 10]);

        $this->actingAs($member, 'member');
        DB::enableQueryLog();

        DB::flushQueryLog();
        Livewire::test(MemberTransactions::class);
        $fiveTxQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        Livewire::test(MemberPoints::class);
        $fivePtQueries = count(DB::getQueryLog());

        Transaction::factory()->count(45)->create(['user_id' => $cashier->id, 'member_id' => $member->id]);
        PointHistory::factory()->count(45)->create(['member_id' => $member->id, 'amount' => 10]);

        DB::flushQueryLog();
        Livewire::test(MemberTransactions::class);
        $fiftyTxQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        Livewire::test(MemberPoints::class);
        $fiftyPtQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertGreaterThan(0, $fiveTxQueries);
        $this->assertSame($fiveTxQueries, $fiftyTxQueries);
        $this->assertGreaterThan(0, $fivePtQueries);
        $this->assertSame($fivePtQueries, $fiftyPtQueries);
    }

    public function test_longest_names_and_large_amounts_render_cleanly_on_member_pages(): void
    {
        $longMemberName = 'Siti Nurhaliza Putri Gorontalo Wulita Kerajinan Tangan Tradisional Nusantara';
        $longProductName = 'Tas Anyaman Karawo Eksklusif Motif Bunga Cengkeh Gorontalo Edisi Koleksi Spesial';
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $member = Member::factory()->gold(transactions: 32, points: 12000)->create(['name' => $longMemberName]);
        $product = Product::factory()->create([
            'name' => $longProductName,
            'price' => 2550100,
            'stock' => 20,
        ]);

        $tx = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 5]],
            PaymentMethod::Tunai,
            13000000,
            $member,
            'tok-long-data',
        );

        $this->actingAs($member->fresh(), 'member')
            ->get('/member')
            ->assertOk()
            ->assertSee($longMemberName)
            ->assertSee('37500 poin');

        $this->actingAs($member->fresh(), 'member');
        Livewire::test(MemberTransactions::class)
            ->call('toggleDetail', $tx->id)
            ->assertSee('Rp12.750.500')
            ->assertSee($longProductName);

        $this->actingAs($member->fresh(), 'member')
            ->get('/member/poin')
            ->assertOk()
            ->assertSee('+25500 poin')
            ->assertSee('37500 poin');
    }
}
