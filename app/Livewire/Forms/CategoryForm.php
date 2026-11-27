<?php

namespace App\Livewire\Forms;

use App\Livewire\Forms\Concerns\ValidatesImage;
use App\Models\Category;
use Livewire\Form;

class CategoryForm extends Form
{
    use ValidatesImage;

    public ?int $categoryId = null;
    public string $name = '';
    public $image = null;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:categories,name,' . $this->categoryId,
            ],
            'image' => $this->imageRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Nama kategori sudah dipakai.',
            ...$this->imageMessages(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        return [
            'name' => 'nama kategori',
            'image' => 'foto kategori',
        ];
    }

    public function fill($values): void
    {
        if ($values instanceof Category) {
            $this->categoryId = $values->id;
            $this->name = $values->name;
            $this->image = null;

            return;
        }

        parent::fill($values);
    }

    public function resetForm(): void
    {
        $this->reset();
    }
}
