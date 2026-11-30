<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Models\Product;
use App\Models\ProductVariant;

// Menyusun keranjang belanja 1–4 item per transaksi dan menguras stok target hingga habis/menipis.
class DemoCartPicker
{
    /** @var array<string, int> */
    private array $depletionRemaining = ['p10' => 40, 'p9' => 39, 'v3b' => 40];

    private int $salesRemaining = 152;

    /**
     * @param  array<string, array{product: Product, variant: ?ProductVariant}>  $skus
     * @return list<array{product: Product, variant: ?ProductVariant, qty: int}>
     */
    public function nextCart(array $skus): array
    {
        $cart = $this->takeDepletionItems($skus);
        $regularKeys = ['v1a', 'v1b', 'v2a', 'v2b', 'v2c', 'v3a', 'p4', 'p5', 'p6', 'p7', 'p8'];
        $target = max(count($cart), mt_rand(1, 3));
        $used = array_keys($cart);

        while (count($cart) < $target) {
            $pick = $regularKeys[mt_rand(0, count($regularKeys) - 1)];
            $holder = $skus[$pick]['variant'] ?? $skus[$pick]['product'];
            if (! in_array($pick, $used, true) && $holder->stock >= 10) {
                $used[] = $pick;
                $cart[$pick] = [
                    'product' => $skus[$pick]['product'],
                    'variant' => $skus[$pick]['variant'],
                    'qty' => mt_rand(1, 2),
                ];
            }
        }

        $this->salesRemaining--;

        return array_values($cart);
    }

    /**
     * @param  array<string, array{product: Product, variant: ?ProductVariant}>  $skus
     * @return array<string, array{product: Product, variant: ?ProductVariant, qty: int}>
     */
    private function takeDepletionItems(array $skus): array
    {
        $picked = [];
        foreach ($this->depletionRemaining as $dKey => $rem) {
            if ($rem <= 0 || count($picked) >= 2) {
                continue;
            }
            if ($rem >= $this->salesRemaining || mt_rand(1, 100) <= 50) {
                $qty = $rem > $this->salesRemaining ? min(3, $rem) : min(2, $rem, mt_rand(1, 2));
                $this->depletionRemaining[$dKey] -= $qty;
                $picked[$dKey] = [
                    'product' => $skus[$dKey]['product'],
                    'variant' => $skus[$dKey]['variant'],
                    'qty' => $qty,
                ];
            }
        }

        return $picked;
    }
}
