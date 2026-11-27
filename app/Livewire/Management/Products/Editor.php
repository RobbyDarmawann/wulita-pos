<?php

namespace App\Livewire\Management\Products;

use App\Actions\Catalog\SaveProduct;
use App\Livewire\Forms\ProductForm;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Editor extends Component
{
    use WithFileUploads;

    public ProductForm $form;

    #[Locked]
    public ?int $productId = null;

    public function mount(?int $product = null): void
    {
        if ($product) {
            $model = Product::findOrFail($product);
            $this->authorize('update', $model);
            $this->productId = $model->id;
            $this->form->fillFromProduct($model);
        } else {
            $this->authorize('create', Product::class);
        }
    }

    public function save(SaveProduct $action): void
    {
        $existing = $this->productId ? Product::findOrFail($this->productId) : null;
        $this->authorize($existing ? 'update' : 'create', $existing ?? Product::class);

        $validated = $this->form->validate();

        $image = $this->form->image instanceof \Illuminate\Http\UploadedFile
            ? $this->form->image
            : null;

        $product = $action->execute($validated, $image, $existing);

        // Produk baru langsung ke halaman ubah agar bisa kelola varian.
        if (! $this->productId) {
            $this->redirect(
                route('pemilik.produk.ubah', $product),
                navigate: true,
            );

            return;
        }

        session()->flash('success', 'Produk berhasil disimpan.');
    }

    public function removeImage(): void
    {
        $this->form->image = null;
    }

    public function render(): View
    {
        $product = $this->productId ? Product::find($this->productId) : null;

        return view('livewire.management.products.editor', [
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'product' => $product,
            'hasVariants' => $product?->hasVariants() ?? false,
        ]);
    }
}
