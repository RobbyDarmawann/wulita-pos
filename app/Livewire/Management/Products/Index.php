<?php

namespace App\Livewire\Management\Products;

use App\Actions\Catalog\DeleteProduct;
use App\Models\Category;
use App\Models\Product;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Produk')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'kat')]
    public string $categoryFilter = '';

    #[Locked]
    public ?int $deleteId = null;

    #[Locked]
    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->authorize('viewAny', Product::class);
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->authorize('viewAny', Product::class);
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->authorize('viewAny', Product::class);
        $this->search = '';
        $this->categoryFilter = '';
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('viewAny', Product::class);
        $this->errorMessage = null;
        $this->deleteId = $id;
        $this->dispatch('open-confirm-modal', name: 'delete-product');
    }

    public function delete(DeleteProduct $action): void
    {
        $product = Product::findOrFail($this->deleteId);
        $this->authorize('delete', $product);
        $this->errorMessage = null;

        try {
            $action->execute($product);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
        } finally {
            $this->deleteId = null;
            $this->dispatch('close-confirm-modal');
        }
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
