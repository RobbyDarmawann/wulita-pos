<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->pemilik()->create();
        $this->category = Category::factory()->create();
    }

    public function test_owner_can_view_products_page(): void
    {
        $this->actingAs($this->owner)
            ->get(route('pemilik.produk'))
            ->assertOk();
    }

    public function test_owner_can_view_add_product_page(): void
    {
        $this->actingAs($this->owner)
            ->get(route('pemilik.produk.tambah'))
            ->assertOk();
    }

    public function test_owner_can_create_product_without_variants(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Editor::class)
            ->set('form.category_id', $this->category->id)
            ->set('form.name', 'Gelang Manik Biru')
            ->set('form.price', '75000')
            ->set('form.stock', '10')
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::where('name', 'Gelang Manik Biru')->first();
        $this->assertNotNull($product);
        $this->assertEquals(75000, $product->price);
        $this->assertEquals(10, $product->stock);
    }

    public function test_product_name_is_required(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Editor::class)
            ->set('form.category_id', $this->category->id)
            ->set('form.name', '')
            ->set('form.price', '50000')
            ->call('save')
            ->assertHasErrors(['form.name' => 'required']);
    }

    public function test_product_price_must_be_positive(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Editor::class)
            ->set('form.category_id', $this->category->id)
            ->set('form.name', 'Test')
            ->set('form.price', '0')
            ->call('save')
            ->assertHasErrors(['form.price' => 'min']);
    }

    public function test_owner_can_enable_redemption(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Editor::class)
            ->set('form.category_id', $this->category->id)
            ->set('form.name', 'Gelang Poin')
            ->set('form.price', '50000')
            ->set('form.stock', '5')
            ->set('form.is_redeemable', true)
            ->set('form.point_price', '100')
            ->set('form.min_level', 'silver')
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::where('name', 'Gelang Poin')->first();
        $this->assertTrue($product->is_redeemable);
        $this->assertEquals(100, $product->point_price);
        $this->assertEquals('silver', $product->min_level->value);
    }

    public function test_point_price_required_when_redeemable(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Editor::class)
            ->set('form.category_id', $this->category->id)
            ->set('form.name', 'Test Poin')
            ->set('form.price', '50000')
            ->set('form.stock', '5')
            ->set('form.is_redeemable', true)
            ->set('form.point_price', '')
            ->call('save')
            ->assertHasErrors(['form.point_price']);
    }

    public function test_owner_can_update_product(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'name' => 'Lama',
            'price' => 50000,
        ]);

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Editor::class, ['product' => $product->id])
            ->set('form.name', 'Baru')
            ->set('form.price', '60000')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Baru', 'price' => 60000]);
    }

    public function test_owner_can_delete_product(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Index::class)
            ->call('confirmDelete', $product->id)
            ->call('delete');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_list_shows_discount_price(): void
    {
        Product::factory()->create([
            'category_id' => $this->category->id,
            'price' => 100000,
            'discount_price' => 80000,
        ]);

        $this->actingAs($this->owner)
            ->get(route('pemilik.produk'))
            ->assertOk()
            ->assertSee('Rp80.000');
    }
}
