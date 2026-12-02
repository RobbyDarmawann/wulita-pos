<?php

namespace App\Livewire;

use App\Actions\Catalog\BuildProductDetailViewData;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::public')]
class PublicProductDetail extends Component
{
    public Product $product;

    public ?int $selectedVariantId = null;

    public function mount(Product $product): void
    {
        $this->product = $product;
    }

    public function selectVariant(?int $variantId): void
    {
        if ($variantId === null || $this->selectedVariantId === $variantId) {
            $this->selectedVariantId = null;

            return;
        }

        $exists = $this->product->variants()->whereKey($variantId)->exists();
        $this->selectedVariantId = $exists ? $variantId : null;
    }

    public function render(BuildProductDetailViewData $builder): View
    {
        return view(
            'livewire.public-product-detail',
            $builder->execute($this->product, $this->selectedVariantId),
        )->title($this->product->name);
    }
}
