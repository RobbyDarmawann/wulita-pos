<?php

namespace App\Livewire\Forms;

use App\Livewire\Forms\Concerns\ValidatesImage;
use Livewire\Form;

class VariantForm extends Form
{
    use ValidatesImage;

    public ?int $variantId = null;
    public string $name = '';
    public string $price = '';
    public string $stock = '0';
    public $image = null;
    public bool $removeImage = false;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'price' => ['nullable', 'integer', 'min:1', 'max:99999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:99999'],
            'image' => $this->imageRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama varian wajib diisi.',
            'name.max' => 'Nama varian maksimal 100 karakter.',
            'price.integer' => 'Harga varian harus berupa bilangan bulat.',
            'price.min' => 'Harga varian minimal 1.',
            'stock.required' => 'Stok varian wajib diisi.',
            'stock.integer' => 'Stok harus berupa bilangan bulat.',
            'stock.min' => 'Stok minimal 0.',
            ...$this->imageMessages(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        return [
            'name' => 'nama varian',
            'price' => 'harga varian',
            'stock' => 'stok varian',
            'image' => 'foto varian',
        ];
    }

    public function resetForm(): void
    {
        $this->reset();
    }
}
