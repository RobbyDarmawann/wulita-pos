<?php

namespace App\Livewire;

use App\Actions\Catalog\QueryCatalogProducts;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::public')]
#[Title('Katalog Produk')]
class PublicCatalog extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'kat')]
    public string $categoryFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = '';
        $this->resetPage();
    }

    public function render(QueryCatalogProducts $catalogQuery): View
    {
        return view(
            'livewire.public-catalog',
            $catalogQuery->execute($this->search, $this->categoryFilter),
        );
    }
}
