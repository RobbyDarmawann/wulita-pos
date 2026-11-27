<?php

namespace App\Livewire\Member;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::member')]
#[Title('Katalog Produk')]
class Catalog extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'kat')]
    public string $categoryFilter = '';

    public function updatedSearch(): void
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');
        $this->search = '';
        $this->categoryFilter = '';
        $this->resetPage();
    }

    public function render(): View
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');
        $term = trim($this->search);

        $products = Product::query()
            ->select(['id', 'category_id', 'name', 'price', 'discount_price', 'image', 'stock'])
            ->with(['category:id,name', 'variants:id,product_id,stock'])
            ->when($term !== '', function ($query) use ($term): void {
                $query->where('name', 'like', $term . '%');
            })
            ->when(
                $this->categoryFilter !== '' && ctype_digit($this->categoryFilter),
                function ($query): void {
                    $query->where('category_id', (int) $this->categoryFilter);
                },
            )
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.member.catalog', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
