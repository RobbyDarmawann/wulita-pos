<?php

declare(strict_types=1);

namespace App\Actions\Sale;

use App\Models\Product;
use App\Models\ProductVariant;
use DomainException;
use Illuminate\Support\Collection;

// Mengunci baris stok terurut id, memeriksa ulang jumlahnya, lalu mengurangi di transaksi yang sama (K9).
class DecreaseStock
{
    /**
     * Wajib dipanggil di dalam DB::transaction.
     *
     * @param  array<string, array{product_id: int, variant_id: ?int, qty: int}>  $items
     * @return list<array{product: Product, variant: ?ProductVariant, qty: int}>
     */
    public function execute(array $items): array
    {
        // Produk lalu varian, masing-masing terurut id, agar urutan kunci konsisten dan deadlock berkurang.
        $products = Product::query()
            ->whereKey(array_column($items, 'product_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $variants = ProductVariant::query()
            ->whereKey(array_filter(array_column($items, 'variant_id')))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($items as $item) {
            $lines[] = $this->decreaseLine($item, $products, $variants);
        }

        return $lines;
    }

    /**
     * @param  array{product_id: int, variant_id: ?int, qty: int}  $item
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, ProductVariant>  $variants
     * @return array{product: Product, variant: ?ProductVariant, qty: int}
     */
    private function decreaseLine(array $item, Collection $products, Collection $variants): array
    {
        $product = $products->get($item['product_id'])
            ?? throw new DomainException('Produk di keranjang sudah tidak tersedia. Hapus lalu pilih ulang produknya.');
        $variant = $this->resolveVariant($item, $product, $variants);
        $stockRow = $variant ?? $product;

        // Pemeriksaan ulang sesudah baris terkunci; stok tidak pernah boleh negatif.
        if ($stockRow->stock < $item['qty']) {
            $label = $variant ? "{$product->name} — {$variant->name}" : $product->name;

            throw new DomainException("Jumlah melebihi stok. Stok \"{$label}\" tersisa {$stockRow->stock}.");
        }

        $stockRow->decrement('stock', $item['qty']);

        return ['product' => $product, 'variant' => $variant, 'qty' => $item['qty']];
    }

    /**
     * @param  array{product_id: int, variant_id: ?int, qty: int}  $item
     * @param  Collection<int, ProductVariant>  $variants
     */
    private function resolveVariant(array $item, Product $product, Collection $variants): ?ProductVariant
    {
        if ($item['variant_id'] === null) {
            if ($product->variants()->exists()) {
                throw new DomainException("Pilih varian untuk \"{$product->name}\" terlebih dahulu.");
            }

            return null;
        }

        $variant = $variants->get($item['variant_id']);

        if ($variant === null || $variant->product_id !== $product->id) {
            throw new DomainException('Varian di keranjang sudah tidak tersedia. Hapus lalu pilih ulang produknya.');
        }

        return $variant;
    }
}
