<?php

namespace App\Livewire\Management\Products;

use App\Actions\Catalog\DeleteVariant;
use App\Actions\Catalog\SaveVariant;
use App\Livewire\Forms\VariantForm;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Variants extends Component
{
    use WithFileUploads;

    public VariantForm $form;

    #[Locked]
    public int $productId;

    #[Locked]
    public ?int $deleteId = null;

    #[Locked]
    public ?string $existingImageUrl = null;

    public bool $editing = false;

    public function mount(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $this->authorize('update', $product);
        $this->productId = $product->id;
    }

    public function startCreate(): void
    {
        $this->authorize('update', Product::findOrFail($this->productId));
        $this->form->resetForm();
        $this->existingImageUrl = null;
        $this->editing = true;
    }

    public function save(SaveVariant $action): void
    {
        $product = Product::findOrFail($this->productId);
        $this->authorize('update', $product);

        $validated = $this->form->validate();
        $existing = $this->form->variantId
            ? ProductVariant::where('product_id', $this->productId)->findOrFail($this->form->variantId)
            : null;
        $image = $this->form->image instanceof UploadedFile ? $this->form->image : null;

        $action->execute($validated, $this->productId, $existing, $image, $this->form->removeImage);

        $this->form->resetForm();
        $this->existingImageUrl = null;
        $this->editing = false;
    }

    public function edit(int $id): void
    {
        $variant = ProductVariant::where('product_id', $this->productId)->findOrFail($id);
        $this->authorize('update', $variant->product);

        $this->form->variantId = $variant->id;
        $this->form->name = $variant->name;
        $this->form->price = $variant->price !== null ? (string) $variant->price : '';
        $this->form->stock = (string) $variant->stock;
        $this->form->image = null;
        $this->form->removeImage = false;
        $this->existingImageUrl = $variant->thumbnailUrl();
        $this->editing = true;
    }

    public function markRemoveImage(): void
    {
        $this->authorize('update', Product::findOrFail($this->productId));
        $this->form->removeImage = true;
        $this->form->image = null;
        $this->existingImageUrl = null;
    }

    public function cancelEdit(): void
    {
        $this->authorize('update', Product::findOrFail($this->productId));
        $this->form->resetForm();
        $this->existingImageUrl = null;
        $this->editing = false;
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('update', Product::findOrFail($this->productId));
        $this->deleteId = $id;
        $this->dispatch('open-confirm-modal', name: 'delete-variant');
    }

    public function delete(DeleteVariant $action): void
    {
        $variant = ProductVariant::where('product_id', $this->productId)
            ->findOrFail($this->deleteId);
        $this->authorize('update', $variant->product);

        $action->execute($variant);
        $this->deleteId = null;
    }

    public function render(): View
    {
        $this->authorize('update', Product::findOrFail($this->productId));

        return view('livewire.management.products.variants', [
            'variants' => ProductVariant::where('product_id', $this->productId)
                ->orderBy('name')
                ->get(),
        ]);
    }
}
