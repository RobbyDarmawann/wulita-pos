<?php

namespace App\Livewire\Member;

use App\Actions\Catalog\BuildProductDetailViewData;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::member')]
class ProductDetail extends Component
{
    public Product $product;

    public ?int $selectedVariantId = null;

    public function mount(Product $product): void
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');
        $this->product = $product;
    }

    public function selectVariant(?int $variantId): void
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');

        if ($variantId === null || $this->selectedVariantId === $variantId) {
            $this->selectedVariantId = null;

            return;
        }

        $exists = $this->product->variants()->whereKey($variantId)->exists();
        $this->selectedVariantId = $exists ? $variantId : null;
    }

    public function render(BuildProductDetailViewData $builder): View
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');

        return view(
            'livewire.member.product-detail',
            $builder->execute($this->product, $this->selectedVariantId),
        )->title($this->product->name);
    }
}
