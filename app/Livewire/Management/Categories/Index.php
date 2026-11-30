<?php

namespace App\Livewire\Management\Categories;

use App\Actions\Catalog\DeleteCategory;
use App\Actions\Catalog\SaveCategory;
use App\Livewire\Forms\CategoryForm;
use App\Models\Category;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Title('Kategori')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public CategoryForm $form;

    public bool $editing = false;

    #[Locked]
    public ?int $deleteId = null;

    #[Locked]
    public ?string $errorMessage = null;

    public function save(SaveCategory $action): void
    {
        $this->authorize('create', Category::class);
        $this->errorMessage = null;
        $validated = $this->form->validate();
        $category = $this->resolveCategoryForSave();
        $image = $this->form->image instanceof \Illuminate\Http\UploadedFile ? $this->form->image : null;

        $action->execute(['name' => $validated['name']], $image, $category);

        $this->form->resetForm();
        $this->editing = false;
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('update', $category);
        $this->errorMessage = null;

        $this->form->fill($category);
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->authorize('viewAny', Category::class);
        $this->form->resetForm();
        $this->editing = false;
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('viewAny', Category::class);
        $this->errorMessage = null;
        $this->deleteId = $id;
        $this->dispatch('open-confirm-modal', name: 'delete-category');
    }

    public function delete(DeleteCategory $action): void
    {
        $category = Category::findOrFail($this->deleteId);
        $this->authorize('delete', $category);
        $this->errorMessage = null;

        try {
            $action->execute($category);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
        } finally {
            $this->deleteId = null;
            $this->dispatch('close-confirm-modal');
        }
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

    private function resolveCategoryForSave(): ?Category
    {
        if (! $this->form->categoryId) {
            return null;
        }

        $category = Category::findOrFail($this->form->categoryId);
        $this->authorize('update', $category);

        return $category;
    }
}
