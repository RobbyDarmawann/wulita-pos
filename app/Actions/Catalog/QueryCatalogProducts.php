<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

// Memusatkan kueri katalog berpaginasi agar katalog publik (/) dan member (/member/katalog) memakai satu sumber (5B-7).
class QueryCatalogProducts
{
    /**
     * @return array{products: LengthAwarePaginator, categories: Collection<int, string>}
     */
    public function execute(string $search, string $categoryFilter): array
    {
        $term = trim($search);
        $categoryId = $categoryFilter !== '' && ctype_digit($categoryFilter)
            ? (int) $categoryFilter
            : null;

        $products = Product::query()
            ->select(['id', 'category_id', 'name', 'slug', 'price', 'discount_price', 'image', 'stock'])
            ->with(['category:id,name', 'variants:id,product_id,stock'])
            ->when($term !== '', function ($query) use ($term): void {
                $query->where('name', 'like', $term . '%');
            })
            ->when($categoryId !== null, function ($query) use ($categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->orderBy('name')
            ->paginate(10);

        return [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
        ];
    }
}
