<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VariantStockTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->pemilik()->create();
        $category = Category::factory()->create();
        $this->product = Product::factory()->create([
            'category_id' => $category->id,
            'stock' => 0,
        ]);
    }

    public function test_owner_can_add_variant(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Variants::class, ['productId' => $this->product->id])
            ->set('form.name', 'Merah')
            ->set('form.stock', '5')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $this->product->id,
            'name' => 'Merah',
            'stock' => 5,
        ]);
    }

    public function test_total_stock_equals_sum_of_variant_stocks(): void
    {
        ProductVariant::factory()->create([
            'product_id' => $this->product->id,
            'name' => 'Merah',
            'stock' => 5,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $this->product->id,
            'name' => 'Biru',
            'stock' => 8,
        ]);

        $this->product->refresh();
        $this->product->load('variants');

        $this->assertEquals(13, $this->product->totalStock());
    }

    public function test_product_without_variants_uses_own_stock(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->product->category_id,
            'stock' => 25,
        ]);

        $this->assertEquals(25, $product->totalStock());
    }

    public function test_owner_can_update_variant(): void
    {
        $variant = ProductVariant::factory()->create([
            'product_id' => $this->product->id,
            'name' => 'Hijau',
            'stock' => 3,
        ]);

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Variants::class, ['productId' => $this->product->id])
            ->call('edit', $variant->id)
            ->set('form.name', 'Hijau Tua')
            ->set('form.stock', '10')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'name' => 'Hijau Tua',
            'stock' => 10,
        ]);
    }

    public function test_owner_can_delete_variant(): void
    {
        $variant = ProductVariant::factory()->create([
            'product_id' => $this->product->id,
        ]);

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Products\Variants::class, ['productId' => $this->product->id])
            ->call('confirmDelete', $variant->id)
            ->call('delete');

        $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);
    }
}
