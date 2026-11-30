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

class CartPanel extends Component
{
    private const SESSION_KEY = 'kasir.keranjang';

    #[Locked]
    public ?string $notice = null;

    #[On('cart-add')]
    public function addItem(int $productId, ?int $variantId = null): void
    {
        $this->authorize('create', Transaction::class);
        $this->notice = null;

        $items = $this->storedItems();
        $key = $this->itemKey($productId, $variantId);
        $this->storeCheckedQuantity($items, $key, $productId, $variantId, ($items[$key]['qty'] ?? 0) + 1);
    }

    public function incrementItem(string $key): void
    {
        $this->authorize('create', Transaction::class);
        $this->notice = null;

        $items = $this->storedItems();

        if (! isset($items[$key])) {
            return;
        }

        $line = $items[$key];
        $this->storeCheckedQuantity($items, $key, $line['product_id'], $line['variant_id'], $line['qty'] + 1);
    }

    public function decrementItem(string $key): void
    {
        $this->authorize('create', Transaction::class);
        $this->notice = null;

        $items = $this->storedItems();

        if (! isset($items[$key])) {
            return;
        }

        if ($items[$key]['qty'] <= 1) {
            unset($items[$key]);
        } else {
            $items[$key]['qty']--;
        }

        $this->saveItems($items);
    }

    public function removeItem(string $key): void
    {
        $this->authorize('create', Transaction::class);
        $this->notice = null;

        $items = $this->storedItems();
        unset($items[$key]);
        $this->saveItems($items);
    }

    #[On('sale-completed')]
    #[On('new-sale')]
    public function clearCart(): void
    {
        $this->authorize('create', Transaction::class);
        $this->notice = null;
        session()->forget(self::SESSION_KEY);
    }

    public function render(SaleCalculator $calculator): View
    {
        $this->authorize('create', Transaction::class);
        $quote = $calculator->quote($this->storedItems());

        return view('livewire.cashier.cart-panel', [
            'lines' => $quote['lines'],
            'subtotal' => $quote['total'],
        ]);
    }

    /**
     * @return array<string, array{product_id: int, variant_id: ?int, qty: int}>
     */
    private function storedItems(): array
    {
        $items = session(self::SESSION_KEY, []);

        return is_array($items) ? $items : [];
    }

    /**
     * @param  array<string, array{product_id: int, variant_id: ?int, qty: int}>  $items
     */
    private function saveItems(array $items): void
    {
        session()->put(self::SESSION_KEY, $items);
        $this->dispatch('cart-updated')->to(PaymentPanel::class);
    }

    /** @param array<string, array{product_id: int, variant_id: ?int, qty: int}> $items */
    private function storeCheckedQuantity(
        array $items,
        string $key,
        int $productId,
        ?int $variantId,
        int $nextQty,
    ): void {
        $stockInfo = $this->resolveAvailableStock($productId, $variantId);

        if ($stockInfo === null) {
            $this->notice = 'Produk atau varian tidak valid.';

            return;
        }

        if ($nextQty > $stockInfo['stock']) {
            $this->notice = "Jumlah melebihi stok. Stok \"{$stockInfo['label']}\" tersisa {$stockInfo['stock']}.";

            return;
        }

        $items[$key] = ['product_id' => $productId, 'variant_id' => $variantId, 'qty' => $nextQty];
        $this->saveItems($items);
    }

    private function itemKey(int $productId, ?int $variantId): string
    {
        return $productId . '-' . ($variantId ?? 0);
    }

    /**
     * @return array{stock: int, label: string}|null
     */
    private function resolveAvailableStock(int $productId, ?int $variantId): ?array
    {
        $product = Product::query()->select(['id', 'name', 'stock'])->withCount('variants')->find($productId);

        if ($product === null) {
            return null;
        }

        if ($variantId === null) {
            return $product->variants_count > 0 ? null : ['stock' => $product->stock, 'label' => $product->name];
        }

        $variant = ProductVariant::query()->select(['id', 'product_id', 'name', 'stock'])->find($variantId);

        if ($variant === null || $variant->product_id !== $product->id) {
            return null;
        }

        return ['stock' => $variant->stock, 'label' => "{$product->name} — {$variant->name}"];
    }
}
