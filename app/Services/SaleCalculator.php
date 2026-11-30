<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use DomainException;

// Satu-satunya tempat harga satuan, subtotal, total, dan kembalian dihitung; angka dari klien diabaikan (K16).
class SaleCalculator
{
    public function unitPrice(Product $product, ?ProductVariant $variant): int
    {
        // Harga khusus varian bila diisi; selain itu harga final produk (harga promo bila ada).
        return $variant?->price ?? $product->finalPrice();
    }

    /**
     * @param  list<array{product: Product, variant: ?ProductVariant, qty: int, key?: string}>  $lines
     * @return array{lines: list<array<string, mixed>>, total: int}
     */
    public function calculateTotal(array $lines): array
    {
        $priced = [];
        $total = 0;

        foreach ($lines as $line) {
            $price = $this->unitPrice($line['product'], $line['variant']);
            $subtotal = $price * $line['qty'];
            $total += $subtotal;
            $priced[] = [...$line, 'price' => $price, 'subtotal' => $subtotal];
        }

        return ['lines' => $priced, 'total' => $total];
    }

    /**
     * Pratinjau keranjang untuk tampilan; baris yang tidak valid dilewati (checkout memeriksa ulang).
     *
     * @param  array<string, array{product_id: int, variant_id: ?int, qty: int}>  $items
     * @return array{lines: list<array<string, mixed>>, total: int}
     */
    public function quote(array $items): array
    {
        $products = Product::query()
            ->select(['id', 'name', 'price', 'discount_price'])
            ->whereKey(array_column($items, 'product_id'))
            ->get()
            ->keyBy('id');
        $variants = ProductVariant::query()
            ->select(['id', 'product_id', 'name', 'price'])
            ->whereKey(array_filter(array_column($items, 'variant_id')))
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($items as $key => $item) {
            $product = $products->get($item['product_id']);
            $variant = $item['variant_id'] ? $variants->get($item['variant_id']) : null;

            if ($product === null || ($item['variant_id'] && $variant?->product_id !== $product->id)) {
                continue;
            }

            $lines[] = ['key' => (string) $key, 'product' => $product, 'variant' => $variant, 'qty' => $item['qty']];
        }

        return $this->calculateTotal($lines);
    }

    /**
     * @return array{amount_paid: int, change_amount: int}
     */
    public function settlePayment(PaymentMethod $method, int $total, ?int $amountPaid): array
    {
        // QRIS dikonfirmasi manual sebesar total; tidak ada uang tunai yang diterima atau dikembalikan.
        if ($method === PaymentMethod::Qris) {
            return ['amount_paid' => $total, 'change_amount' => 0];
        }

        if ($amountPaid === null || $amountPaid < $total) {
            throw new DomainException('Uang diterima kurang dari total belanja. Periksa kembali nominalnya.');
        }

        return ['amount_paid' => $amountPaid, 'change_amount' => $amountPaid - $total];
    }

    /**
     * @return array{change: int, shortfall: int}
     */
    public function previewChange(int $total, ?int $amountPaid): array
    {
        $paid = $amountPaid ?? 0;

        return [
            'change' => max(0, $paid - $total),
            'shortfall' => max(0, $total - $paid),
        ];
    }

    /**
     * Gabungkan baris yang menunjuk stok yang sama agar pemeriksaan stok memakai jumlah total.
     *
     * @param  list<array{product_id: int, variant_id: ?int, qty: int}>  $items
     * @return array<string, array{product_id: int, variant_id: ?int, qty: int}>
     */
    public function mergeCartItems(array $items): array
    {
        $merged = [];

        foreach ($items as $item) {
            $key = $item['product_id'] . '-' . ($item['variant_id'] ?? 0);
            $merged[$key] ??= ['product_id' => $item['product_id'], 'variant_id' => $item['variant_id'], 'qty' => 0];
            $merged[$key]['qty'] += $item['qty'];
        }

        return $merged;
    }
}
