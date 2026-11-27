<?php

namespace Tests\Feature\Member;

use App\Livewire\Management\Members\Index as MembersIndex;
use App\Livewire\Member\Catalog as MemberCatalog;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class MemberAreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_home_displays_bronze_silver_and_gold_progress_correctly(): void
    {
        $bronze = Member::factory()->bronze(transactions: 3, points: 120)->create(['name' => 'Ayu Bronze']);
        $silver = Member::factory()->silver(transactions: 15, points: 480)->create(['name' => 'Rina Silver']);
        $gold = Member::factory()->gold(transactions: 35, points: 1500)->create(['name' => 'Dewi Gold']);

        $this->actingAs($bronze, 'member')
            ->get('/member')
            ->assertOk()
            ->assertSee('Ayu Bronze')
            ->assertSee('Bronze')
            ->assertSee('120 poin')
            ->assertSee('3 transaksi — kurang 8 transaksi menuju Silver');

        $this->actingAs($silver, 'member')
            ->get('/member')
            ->assertOk()
            ->assertSee('Rina Silver')
            ->assertSee('Silver')
            ->assertSee('480 poin')
            ->assertSee('15 transaksi — kurang 16 transaksi menuju Gold');

        $this->actingAs($gold, 'member')
            ->get('/member')
            ->assertOk()
            ->assertSee('Dewi Gold')
            ->assertSee('Gold')
            ->assertSee('1500 poin')
            ->assertSee('Level tertinggi');
    }

    public function test_member_catalog_is_read_only_and_shows_final_price_and_out_of_stock_marker(): void
    {
        $category = Category::factory()->create(['name' => 'Anyaman']);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Tas Karawo Klasik',
            'price' => 150000,
            'discount_price' => null,
            'stock' => 7,
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Dompet Manik Promo',
            'price' => 90000,
            'discount_price' => 75000,
            'stock' => 0,
        ]);

        $variantProduct = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Gelang Etnik Varian',
            'price' => 45000,
            'stock' => 25,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $variantProduct->id,
            'name' => 'Merah',
            'stock' => 0,
        ]);

        $member = Member::factory()->create();

        $this->actingAs($member, 'member')
            ->get('/member/katalog')
            ->assertOk()
            ->assertSee('Tas Karawo Klasik')
            ->assertSee('Rp150.000')
            ->assertSee('Tersedia')
            ->assertSee('Stok 7')
            ->assertSee('Dompet Manik Promo')
            ->assertSee('Rp75.000')
            ->assertSee('Gelang Etnik Varian')
            ->assertSee('Habis')
            ->assertSee('Stok habis')
            ->assertDontSee('Beli')
            ->assertDontSee('Tambah ke Keranjang')
            ->assertDontSee('Masukkan Keranjang');
    }

    public function test_member_catalog_filters_by_category_and_search(): void
    {
        $catA = Category::factory()->create(['name' => 'Rajut']);
        $catB = Category::factory()->create(['name' => 'Anyaman']);

        Product::factory()->create(['category_id' => $catA->id, 'name' => 'Topi Rajut']);
        Product::factory()->create(['category_id' => $catB->id, 'name' => 'Keranjang Rotan']);

        $this->actingAs(Member::factory()->create(), 'member');

        Livewire::test(MemberCatalog::class)
            ->set('categoryFilter', (string) $catA->id)
            ->assertSee('Topi Rajut')
            ->assertDontSee('Keranjang Rotan')
            ->call('resetFilters')
            ->assertSee('Topi Rajut')
            ->assertSee('Keranjang Rotan')
            ->set('search', 'Keranjang')
            ->assertSee('Keranjang Rotan')
            ->assertDontSee('Topi Rajut');
    }

    public function test_xss_payloads_in_member_and_product_names_are_escaped(): void
    {
        $member = Member::factory()->create(['name' => '<script>alert("xss")</script>']);
        $category = Category::factory()->create();
        Product::factory()->create([
            'category_id' => $category->id,
            'name' => '<img src=x onerror=alert(1)>',
        ]);

        $this->actingAs($member, 'member')
            ->get('/member')
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee(e('<script>alert("xss")</script>'), false);

        $this->actingAs($member, 'member')
            ->get('/member/katalog')
            ->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee(e('<img src=x onerror=alert(1)>'), false);
    }

    public function test_member_catalog_queries_do_not_grow_between_five_and_fifty_rows(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(5)->create(['category_id' => $category->id]);
        $member = Member::factory()->create();

        $this->actingAs($member, 'member');
        DB::enableQueryLog();
        DB::flushQueryLog();
        Livewire::test(MemberCatalog::class);
        $fiveQueries = count(DB::getQueryLog());

        Product::factory()->count(45)->create(['category_id' => $category->id]);
        DB::flushQueryLog();
        Livewire::test(MemberCatalog::class);
        $fiftyQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertGreaterThan(0, $fiveQueries);
        $this->assertSame($fiveQueries, $fiftyQueries);
    }

    public function test_owner_member_list_queries_do_not_grow_between_five_and_fifty_rows(): void
    {
        Member::factory()->count(5)->create();
        $owner = User::factory()->pemilik()->create();

        $this->actingAs($owner, 'web');
        DB::enableQueryLog();
        DB::flushQueryLog();
        Livewire::test(MembersIndex::class);
        $fiveQueries = count(DB::getQueryLog());

        Member::factory()->count(45)->create();
        DB::flushQueryLog();
        Livewire::test(MembersIndex::class);
        $fiftyQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertGreaterThan(0, $fiveQueries);
        $this->assertSame($fiveQueries, $fiftyQueries);
    }
}
