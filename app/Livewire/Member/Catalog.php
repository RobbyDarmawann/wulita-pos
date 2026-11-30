<?php

namespace App\Livewire\Member;

use App\Actions\Catalog\QueryCatalogProducts;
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

    public function render(QueryCatalogProducts $catalogQuery): View
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');

        return view(
            'livewire.member.catalog',
            $catalogQuery->execute($this->search, $this->categoryFilter),
        );
    }
}
