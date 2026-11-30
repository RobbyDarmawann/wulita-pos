<?php

namespace Tests\Feature\Sale;

use App\Actions\Catalog\DeleteVariant;
use App\Actions\Sale\CheckoutSale;
use App\Actions\Shift\OpenShift;
use App\Enums\PaymentMethod;
use App\Livewire\Management\Categories\Index as CategoriesIndex;
use App\Livewire\Management\Products\Index as ProductsIndex;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SoldProductDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sold_product_and_its_category_cannot_be_deleted_and_show_indonesian_rejection(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $category = Category::factory()->create(['name' => 'Anyaman Rotan']);
        $soldProduct = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Keranjang Rotan',
            'price' => 90000,
            'stock' => 5,
        ]);

        app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $soldProduct->id, 'variant_id' => null, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            (string) Str::uuid(),
        );

        $this->actingAs($owner);

        Livewire::test(ProductsIndex::class)
            ->call('confirmDelete', $soldProduct->id)
            ->call('delete')
            ->assertSee('Keranjang Rotan')
            ->assertSee('sudah tercatat pada riwayat penjualan dan tidak dapat dihapus');

        $this->assertDatabaseHas('products', ['id' => $soldProduct->id]);

        Livewire::test(CategoriesIndex::class)
            ->call('confirmDelete', $category->id)
            ->call('delete')
            ->assertSee('Anyaman Rotan')
            ->assertSee('memuat produk yang sudah pernah terjual dan tidak dapat dihapus');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_deleting_sold_variant_sets_variant_id_null_while_preserving_snapshot(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $product = Product::factory()->create(['name' => 'Gelang Manik', 'price' => 40000]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Biru Laut',
            'price' => 45000,
            'stock' => 3,
        ]);

        $transaction = app(CheckoutSale::class)->execute(
            $cashier,
            [['product_id' => $product->id, 'variant_id' => $variant->id, 'qty' => 1]],
            PaymentMethod::Qris,
            null,
            null,
            (string) Str::uuid(),
        );

        app(DeleteVariant::class)->execute($variant);

        $item = $transaction->items()->firstOrFail()->fresh();
        $this->assertNull($item?->variant_id);
        $this->assertSame('Gelang Manik', $item?->product_name);
        $this->assertSame('Biru Laut', $item?->variant_name);
        $this->assertSame(45000, $item?->price);
    }
}
