<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductListQueryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->pemilik()->create();
    }

    public function test_product_list_uses_pagination(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(20)->create(['category_id' => $category->id]);

        $this->actingAs($this->owner)
            ->get(route('pemilik.produk'))
            ->assertOk()
            ->assertSee('Berikutnya');
    }

    public function test_search_filters_by_name_prefix(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id, 'name' => 'Gelang Manik']);
        Product::factory()->create(['category_id' => $category->id, 'name' => 'Kalung Mutiara']);

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Index::class)
            ->set('search', 'Gelang')
            ->assertSee('Gelang Manik')
            ->assertDontSee('Kalung Mutiara');
    }

    public function test_category_filter_works(): void
    {
        $cat1 = Category::factory()->create(['name' => 'Gelang']);
        $cat2 = Category::factory()->create(['name' => 'Kalung']);
        Product::factory()->create(['category_id' => $cat1->id, 'name' => 'Produk A']);
        Product::factory()->create(['category_id' => $cat2->id, 'name' => 'Produk B']);

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Index::class)
            ->set('categoryFilter', $cat1->id)
            ->assertSee('Produk A')
            ->assertDontSee('Produk B');
    }

    public function test_eager_loading_prevents_n_plus_one(): void
    {
        $category = Category::factory()->create();
        $products = Product::factory()->count(5)->create(['category_id' => $category->id]);

        foreach ($products as $product) {
            ProductVariant::factory()->count(2)->create(['product_id' => $product->id]);
        }

        // Jumlah query harus tetap sama dengan 5 atau 50 baris data.
        \Illuminate\Support\Facades\DB::enableQueryLog();

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Index::class);

        $queryCount = count(\Illuminate\Support\Facades\DB::getQueryLog());

        // Query: produk + kategori + varian + user auth + pagination = seharusnya < 15.
        $this->assertLessThan(15, $queryCount, "Terlalu banyak query: $queryCount (kemungkinan N+1).");
    }
}
