<?php

namespace Tests\Feature\Loyalty;

use App\Actions\Loyalty\GenerateQrSvg;
use App\Enums\Level;
use App\Enums\RedemptionStatus;
use App\Livewire\Member\Redemptions as MemberRedemptions;
use App\Livewire\Member\Vouchers as MemberVouchers;
use App\Models\Category;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redemption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class MemberRedemptionVoucherTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_catalog_enforces_level_locks_and_gold_meets_all_levels(): void
    {
        $bronzeProduct = Product::factory()->redeemable(80)->create([
            'name' => 'Gantungan Kunci Kayu',
            'min_level' => Level::Bronze,
            'stock' => 5,
        ]);
        $silverProduct = Product::factory()->redeemable(150)->create([
            'name' => 'Dompet Rajut Karawo',
            'min_level' => Level::Silver,
            'stock' => 5,
        ]);
        $goldProduct = Product::factory()->redeemable(250)->create([
            'name' => 'Tas Anyaman Eksklusif',
            'min_level' => Level::Gold,
            'stock' => 5,
        ]);
        $regularProduct = Product::factory()->create([
            'name' => 'Produk Biasa Non Tukar',
            'is_redeemable' => false,
            'stock' => 5,
        ]);

        $bronzeMember = Member::factory()->bronze(3, 500)->create();
        $this->actingAs($bronzeMember, 'member');

        $this->get('/member/penukaran')
            ->assertOk()
            ->assertSee($bronzeProduct->name)
            ->assertSee($silverProduct->name)
            ->assertSee($goldProduct->name)
            ->assertDontSee($regularProduct->name)
            ->assertSee('Terkunci · Syarat minimal Level Silver')
            ->assertSee('Terkunci · Syarat minimal Level Gold');

        Livewire::test(MemberRedemptions::class)
            ->call('createVoucher', $silverProduct->id)
            ->assertSee('membutuhkan minimal level Silver');

        $this->assertSame(0, Redemption::query()->count());

        $goldMember = Member::factory()->gold(35, 500)->create();
        $this->actingAs($goldMember, 'member');

        $this->get('/member/penukaran')
            ->assertOk()
            ->assertDontSee('Terkunci · Syarat minimal');
    }

    public function test_creating_voucher_keeps_points_and_stock_intact_and_qr_contains_only_code(): void
    {
        $member = Member::factory()->bronze(2, 250)->create([
            'name' => 'Rahasia Pelanggan',
            'phone' => '081277776666',
        ]);
        $product = Product::factory()->redeemable(100)->create([
            'name' => 'Tempat Tisu Anyaman',
            'stock' => 4,
        ]);

        $this->actingAs($member, 'member');

        Livewire::test(MemberRedemptions::class)
            ->call('createVoucher', $product->id)
            ->assertRedirect(route('member.voucher'));

        $voucher = Redemption::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^WLT-[A-Z0-9]{6}$/', $voucher->code);
        $this->assertSame(RedemptionStatus::Menunggu, $voucher->status);
        $this->assertSame(100, $voucher->points_spent);
        $this->assertNull($voucher->user_id);
        $this->assertNull($voucher->processed_at);

        $this->assertSame(250, $member->fresh()->points_balance);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(0, PointHistory::query()->count());

        $this->get('/member/voucher')
            ->assertOk()
            ->assertSee('Voucher Saya')
            ->assertSee($voucher->code)
            ->assertSee('<svg', false);

        $this->expectException(InvalidArgumentException::class);
        app(GenerateQrSvg::class)->execute('081277776666-Rahasia Pelanggan');
    }

    public function test_member_can_redeem_variant_product_and_cancel_waiting_voucher(): void
    {
        $member = Member::factory()->silver(12, 300)->create();
        $product = Product::factory()->redeemable(120)->create([
            'name' => 'Gelang Manik Gorontalo',
            'min_level' => Level::Silver,
            'stock' => 0,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Merah Marun',
            'stock' => 3,
        ]);

        $this->actingAs($member, 'member');

        Livewire::test(MemberRedemptions::class)
            ->call('createVoucher', $product->id)
            ->assertSee('Pilih varian untuk produk');

        Livewire::test(MemberRedemptions::class)
            ->set("selectedVariants.{$product->id}", (string) $variant->id)
            ->call('createVoucher', $product->id)
            ->assertRedirect(route('member.voucher'));

        $voucher = Redemption::query()->firstOrFail();
        $this->assertSame($variant->id, $voucher->variant_id);

        Livewire::test(MemberVouchers::class)
            ->call('promptCancel', $voucher->id)
            ->assertDispatched('open-confirm-modal', name: 'batalkan-voucher')
            ->call('confirmCancel')
            ->assertSee('berhasil dibatalkan');

        $this->assertSame(RedemptionStatus::Dibatalkan, $voucher->fresh()->status);
        $this->assertSame(300, $member->fresh()->points_balance);
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertSame(0, PointHistory::query()->count());
    }

    public function test_member_cannot_cancel_another_members_voucher_and_queries_do_not_grow(): void
    {
        $ownerMember = Member::factory()->bronze(1, 200)->create();
        $otherMember = Member::factory()->bronze(1, 200)->create();
        $voucher = Redemption::factory()->create(['member_id' => $ownerMember->id]);

        $this->actingAs($otherMember, 'member');

        $this->get('/member/voucher')
            ->assertOk()
            ->assertDontSee($voucher->code);

        Livewire::test(MemberVouchers::class)
            ->call('cancelVoucher', $voucher->id)
            ->assertForbidden();

        $this->assertSame(RedemptionStatus::Menunggu, $voucher->fresh()->status);

        $category = Category::factory()->create();
        Product::factory()->count(5)->redeemable(50)->create([
            'category_id' => $category->id,
            'stock' => 3,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/member/penukaran')->assertOk();
        $fiveRowQueries = count(DB::getQueryLog());

        Product::factory()->count(45)->redeemable(50)->create([
            'category_id' => $category->id,
            'stock' => 3,
        ]);

        DB::flushQueryLog();
        $this->get('/member/penukaran')->assertOk();
        $fiftyRowQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($fiveRowQueries, $fiftyRowQueries);
    }
}
