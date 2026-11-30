<?php

namespace Tests\Feature\Loyalty;

use App\Actions\Sale\CheckoutSale;
use App\Actions\Shift\OpenShift;
use App\Enums\PaymentMethod;
use App\Livewire\Cashier\ReceiptModal;
use App\Livewire\Management\Members\PointHistory as MemberPointHistory;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OwnerMemberPointHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_and_cashier_history_display_earned_points_only_for_member_sales(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $member = Member::factory()->bronze()->create(['name' => 'Kartika Sari']);
        $product = Product::factory()->create(['price' => 150500, 'stock' => 10]);

        $memberSale = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $member,
            (string) Str::uuid(),
        );

        $anonSale = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            (string) Str::uuid(),
        );

        $this->actingAs($cashier)
            ->get('/kasir/riwayat')
            ->assertOk()
            ->assertSee('Kartika Sari')
            ->assertSee('+150 poin');

        $this->actingAs($cashier);
        Livewire::test(ReceiptModal::class, ['reprintMode' => true])
            ->call('openReceipt', $memberSale->id)
            ->assertSee('Poin Didapat')
            ->assertSee('+150 poin');

        Livewire::test(ReceiptModal::class, ['reprintMode' => true])
            ->call('openReceipt', $anonSale->id)
            ->assertDontSee('Poin Didapat');
    }

    public function test_owner_views_member_list_and_clicks_member_to_see_point_history(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $member = Member::factory()->bronze(transactions: 10, points: 100)->create([
            'name' => 'Hendra Wijaya',
        ]);
        $product = Product::factory()->create(['price' => 80000, 'stock' => 5]);

        $sale = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            $member,
            (string) Str::uuid(),
        );

        $detailUrl = route('pemilik.member.poin', $member);

        $this->actingAs($owner)
            ->get('/pemilik/member')
            ->assertOk()
            ->assertSee('Hendra Wijaya')
            ->assertSee('Silver')
            ->assertSee('180 poin')
            ->assertSee($detailUrl, false);

        $this->actingAs($owner)
            ->get($detailUrl)
            ->assertOk()
            ->assertSee('Riwayat Poin — Hendra Wijaya')
            ->assertSee('180 poin')
            ->assertSee('Silver')
            ->assertSee("Poin belanja {$sale->code}")
            ->assertSee('+80 poin')
            ->assertSee($sale->code);
    }

    public function test_non_owners_are_forbidden_from_member_point_history_page(): void
    {
        $targetMember = Member::factory()->create();
        $cashier = User::factory()->kasir()->create();
        $inactiveOwner = User::factory()->pemilik()->inactive()->create();
        $loggedInMember = Member::factory()->create();
        $url = "/pemilik/member/{$targetMember->id}";

        $this->get($url)->assertRedirect('/login');

        $this->actingAs($cashier, 'web')->get($url)->assertForbidden();
        $this->actingAs($inactiveOwner, 'web')->get($url)->assertForbidden();
        $this->actingAs($loggedInMember, 'member')->get($url)->assertForbidden();

        $this->actingAs($cashier, 'web');
        Livewire::test(MemberPointHistory::class, ['member' => $targetMember])->assertForbidden();
    }

    public function test_owner_point_history_queries_do_not_grow_between_five_and_fifty_rows(): void
    {
        $owner = User::factory()->pemilik()->create();
        $member = Member::factory()->create();
        PointHistory::factory()->count(5)->create(['member_id' => $member->id]);

        $this->actingAs($owner);
        DB::enableQueryLog();
        DB::flushQueryLog();
        Livewire::test(MemberPointHistory::class, ['member' => $member]);
        $fiveQueries = count(DB::getQueryLog());

        PointHistory::factory()->count(45)->create(['member_id' => $member->id]);
        DB::flushQueryLog();
        Livewire::test(MemberPointHistory::class, ['member' => $member]);
        $fiftyQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertGreaterThan(0, $fiveQueries);
        $this->assertSame($fiveQueries, $fiftyQueries);
    }
}
