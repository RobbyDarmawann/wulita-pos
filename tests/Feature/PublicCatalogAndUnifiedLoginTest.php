<?php

namespace Tests\Feature;

use App\Livewire\PublicCatalog;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PublicCatalogAndUnifiedLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_public_catalog_with_coarse_stock_and_no_buy_controls(): void
    {
        $catA = Category::factory()->create(['name' => 'Anyaman Pandan']);
        $catB = Category::factory()->create(['name' => 'Rajut Karawo']);

        Product::factory()->create([
            'category_id' => $catA->id,
            'name' => 'Tas Pandan Gorontalo',
            'price' => 180000,
            'discount_price' => 150000,
            'stock' => 7,
        ]);

        $variantProduct = Product::factory()->create([
            'category_id' => $catB->id,
            'name' => 'Dompet Rajut Habis',
            'price' => 65000,
            'stock' => 12,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $variantProduct->id,
            'name' => 'Cokelat',
            'stock' => 0,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('images/logo-wulita.png', false)
            ->assertSee(route('login'))
            ->assertSee(route('member.register'))
            ->assertSee('Tas Pandan Gorontalo')
            ->assertSee('Rp150.000')
            ->assertSee('Rp180.000')
            ->assertSee('Dompet Rajut Habis')
            ->assertSee('Tersedia')
            ->assertSee('Habis')
            ->assertDontSee('Stok 7')
            ->assertDontSee('Stok 12')
            ->assertDontSee('Stok habis')
            ->assertDontSee('Beli')
            ->assertDontSee('Keranjang')
            ->assertDontSee('Bayar');

        Livewire::test(PublicCatalog::class)
            ->set('categoryFilter', (string) $catA->id)
            ->assertSee('Tas Pandan Gorontalo')
            ->assertDontSee('Dompet Rajut Habis')
            ->call('resetFilters')
            ->set('search', 'Dompet')
            ->assertSee('Dompet Rajut Habis')
            ->assertDontSee('Tas Pandan Gorontalo');
    }

    public function test_public_catalog_queries_remain_constant_between_five_and_fifty_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(5)->create(['category_id' => $category->id, 'stock' => 3]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $fiveQueries = count(DB::getQueryLog());

        Product::factory()->count(45)->create(['category_id' => $category->id, 'stock' => 3]);

        DB::flushQueryLog();
        $this->get('/')->assertOk();
        $fiftyQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertGreaterThan(0, $fiveQueries);
        $this->assertSame($fiveQueries, $fiftyQueries);
    }

    public function test_owner_cashier_and_member_login_from_same_form_into_separate_guards(): void
    {
        $owner = User::factory()->pemilik()->create(['username' => 'pemilik1', 'password' => 'sandipemilik']);
        $cashier = User::factory()->kasir()->create(['username' => 'kasir1', 'password' => 'sandikasir']);
        $member = Member::factory()->create(['phone' => '081233334444', 'password' => 'sandimember']);

        $this->post('/login', ['identifier' => 'pemilik1', 'password' => 'sandipemilik'])
            ->assertRedirect('/pemilik');
        $this->assertAuthenticatedAs($owner, 'web');
        $this->assertGuest('member');
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', ['identifier' => 'kasir1', 'password' => 'sandikasir'])
            ->assertRedirect('/kasir');
        $this->assertAuthenticatedAs($cashier, 'web');
        $this->assertGuest('member');
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', ['identifier' => '081233334444', 'password' => 'sandimember'])
            ->assertRedirect('/member');
        $this->assertAuthenticatedAs($member, 'member');
        $this->assertGuest('web');
    }

    public function test_staff_match_never_falls_through_to_member_and_all_errors_are_identical(): void
    {
        User::factory()->kasir()->create(['username' => '081299990000', 'password' => 'sandistaf']);
        User::factory()->kasir()->inactive()->create(['username' => 'stafnonaktif', 'password' => 'sandistaf']);
        Member::factory()->create(['phone' => '081299990000', 'password' => 'sandimember']);
        Member::factory()->create(['phone' => '081277778888', 'password' => 'sandimember']);

        $expected = 'Username atau Nomor HP atau kata sandi salah.';

        $cases = [
            ['identifier' => '081299990000', 'password' => 'sandimember'],
            ['identifier' => 'stafnonaktif', 'password' => 'sandistaf'],
            ['identifier' => '081277778888', 'password' => 'salahsandi'],
            ['identifier' => 'akun-tidak-ada', 'password' => 'apa-saja'],
        ];

        foreach ($cases as $payload) {
            $this->post('/login', $payload)
                ->assertSessionHasErrors(['identifier' => $expected]);
            $this->assertGuest('web');
            $this->assertGuest('member');
        }
    }
}
