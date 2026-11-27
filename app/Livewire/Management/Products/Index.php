<?php

namespace App\Livewire\Management\Products;

use App\Actions\Catalog\DeleteProduct;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'kat')]
    public string $categoryFilter = '';

    #[Locked]
    public ?int $deleteId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->dispatch('open-confirm-modal', name: 'delete-product');
    }

    public function delete(DeleteProduct $action): void
    {
        $product = Product::findOrFail($this->deleteId);
        $this->authorize('delete', $product);

        $action->execute($product);
        $this->deleteId = null;
    }

    public function render(): View
    {
        $this->authorize('viewAny', Product::class);

        $products = Product::query()
            ->with(['category', 'variants'])
            ->when($this->search !== '', function ($q) {
                $q->where('name', 'like', $this->search . '%');
            })
            ->when($this->categoryFilter !== '', function ($q) {
                $q->where('category_id', $this->categoryFilter);
            })
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.management.products.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
