<?php

namespace App\Livewire\Management\Categories;

use App\Actions\Catalog\DeleteCategory;
use App\Actions\Catalog\SaveCategory;
use App\Livewire\Forms\CategoryForm;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public CategoryForm $form;
    public bool $editing = false;

    #[Locked]
    public ?int $deleteId = null;

    public function save(SaveCategory $action): void
    {
        $this->authorize('create', Category::class);
        $validated = $this->form->validate();

        $category = $this->form->categoryId
            ? Category::findOrFail($this->form->categoryId)
            : null;

        if ($category) {
            $this->authorize('update', $category);
        }

        $image = $this->form->image instanceof \Illuminate\Http\UploadedFile
            ? $this->form->image
            : null;

        $action->execute(
            ['name' => $validated['name']],
            $image,
            $category,
        );

        $this->form->resetForm();
        $this->editing = false;
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('update', $category);

        $this->form->fill($category);
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->form->resetForm();
        $this->editing = false;
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->dispatch('open-confirm-modal', name: 'delete-category');
    }

    public function delete(DeleteCategory $action): void
    {
        $category = Category::findOrFail($this->deleteId);
        $this->authorize('delete', $category);

        $action->execute($category);
        $this->deleteId = null;
    }

    public function render(): View
    {
        $this->authorize('viewAny', Category::class);

        return view('livewire.management.categories.index', [
            'categories' => Category::query()
                ->withCount('products')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }
}
