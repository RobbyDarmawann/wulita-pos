<?php

namespace App\Livewire\Cashier;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Services\SaleCalculator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ProductGrid extends Component
{
    use WithPagination;

    public string $search = '';

    #[Locked]
    public ?int $variantProductId = null;

    #[Locked]
    public ?string $notice = null;

    public function updatedSearch(): void
    {
        $this->authorize('create', Transaction::class);
        $this->validate(
            ['search' => ['nullable', 'string', 'max:100']],
            ['search.max' => 'Kata kunci produk paling banyak 100 karakter.'],
        );
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->authorize('create', Transaction::class);
        $this->search = '';
        $this->resetErrorBag('search');
        $this->resetPage();
    }

    public function selectProduct(int $productId): void
    {
        $this->authorize('create', Transaction::class);
        $this->notice = null;

        $product = $this->findProductWithStock($productId);

        if ($product === null) {
            return;
        }

        if ($product->variants_count > 0) {
            $this->variantProductId = $product->id;
            $this->dispatch('open-confirm-modal', name: 'pilih-varian');

            return;
        }

        $this->dispatch('cart-add', productId: $product->id, variantId: null)->to(CartPanel::class);
    }

    public function selectVariant(int $variantId): void
    {
        $this->authorize('create', Transaction::class);
        $this->notice = null;

        $variant = ProductVariant::query()->select(['id', 'product_id', 'name', 'stock'])->find($variantId);

        if ($variant === null || $variant->product_id !== $this->variantProductId) {
            $this->notice = 'Varian tidak ditemukan. Pilih ulang produknya.';

            return;
        }

        if ($variant->stock <= 0) {
            $this->notice = "Stok varian \"{$variant->name}\" habis.";

            return;
        }

        $this->variantProductId = null;
        $this->dispatch('close-confirm-modal');
        $this->dispatch('cart-add', productId: $variant->product_id, variantId: $variant->id)->to(CartPanel::class);
    }

    #[On('sale-completed')]
    public function refreshStock(): void
    {
        // Render ulang agar angka stok di grid mengikuti hasil penjualan terakhir.
        $this->authorize('create', Transaction::class);
    }

    #[On('new-sale')]
    public function resetGrid(): void
    {
        $this->authorize('create', Transaction::class);
        $this->reset('search', 'variantProductId', 'notice');
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(SaleCalculator $calculator): View
    {
        $this->authorize('create', Transaction::class);
        $term = mb_substr(trim($this->search), 0, 100);

        $products = Product::query()
            ->select(['id', 'name', 'price', 'discount_price', 'image', 'stock'])
            ->with('variants:id,product_id,stock')
            ->when($term !== '', fn ($query) => $query->where('name', 'like', $term . '%'))
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.cashier.product-grid', [
            'products' => $products,
            'chooser' => $this->chooserOptions($calculator),
        ]);
    }

    private function findProductWithStock(int $productId): ?Product
    {
        $product = Product::query()
            ->select(['id', 'name', 'stock'])
            ->withCount('variants')
            ->withSum('variants', 'stock')
            ->find($productId);

        if ($product === null) {
            $this->notice = 'Produk tidak ditemukan. Muat ulang daftar produk.';

            return null;
        }

        $stock = $product->variants_count > 0 ? (int) $product->variants_sum_stock : $product->stock;

        if ($stock <= 0) {
            $this->notice = "Stok \"{$product->name}\" habis.";

            return null;
        }

        return $product;
    }

    /**
     * @return array{name: string, variants: list<array{id: int, name: string, price: int, stock: int}>}|null
     */
    private function chooserOptions(SaleCalculator $calculator): ?array
    {
        if ($this->variantProductId === null) {
            return null;
        }

        $product = Product::query()
            ->select(['id', 'name', 'price', 'discount_price'])
            ->with('variants:id,product_id,name,price,stock')
            ->find($this->variantProductId);

        if ($product === null) {
            return null;
        }

        return [
            'name' => $product->name,
            'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'name' => $variant->name,
                'price' => $calculator->unitPrice($product, $variant),
                'stock' => $variant->stock,
            ])->values()->all(),
        ];
    }
}
