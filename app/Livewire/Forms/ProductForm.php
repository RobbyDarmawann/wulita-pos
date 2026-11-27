<?php

namespace App\Livewire\Forms;

use App\Enums\Level;
use App\Livewire\Forms\Concerns\ValidatesImage;
use App\Models\Product;
use Illuminate\Validation\Rule;
use Livewire\Form;

class ProductForm extends Form
{
    use ValidatesImage;

    public ?int $productId = null;
    public string $category_id = '';
    public string $name = '';
    public string $description = '';
    public string $price = '';
    public string $discount_price = '';
    public $image = null;
    public string $stock = '0';
    public bool $is_redeemable = false;
    public string $point_price = '';
    public string $min_level = 'bronze';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => [
                'required',
                'string',
                'max:200',
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'min:1', 'max:99999999'],
            'discount_price' => ['nullable', 'integer', 'min:1', 'max:99999999'],
            'image' => $this->imageRules(),
            'stock' => ['required', 'integer', 'min:0', 'max:99999'],
            'is_redeemable' => ['boolean'],
            'point_price' => [
                Rule::requiredIf($this->is_redeemable),
                'nullable',
                'integer',
                'min:1',
                'max:99999',
            ],
            'min_level' => ['required', Rule::enum(Level::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'name.required' => 'Nama produk wajib diisi.',
            'name.max' => 'Nama produk maksimal 200 karakter.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
            'price.required' => 'Harga wajib diisi.',
            'price.integer' => 'Harga harus berupa bilangan bulat.',
            'price.min' => 'Harga minimal 1.',
            'discount_price.integer' => 'Harga promo harus berupa bilangan bulat.',
            'discount_price.min' => 'Harga promo minimal 1.',
            'stock.required' => 'Stok wajib diisi.',
            'stock.integer' => 'Stok harus berupa bilangan bulat.',
            'stock.min' => 'Stok minimal 0.',
            'point_price.required' => 'Harga poin wajib diisi bila penukaran aktif.',
            'point_price.integer' => 'Harga poin harus berupa bilangan bulat.',
            'point_price.min' => 'Harga poin minimal 1.',
            'min_level.required' => 'Level minimum wajib dipilih.',
            ...$this->imageMessages(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        return [
            'category_id' => 'kategori',
            'name' => 'nama produk',
            'description' => 'deskripsi',
            'price' => 'harga',
            'discount_price' => 'harga promo',
            'image' => 'foto produk',
            'stock' => 'stok',
            'point_price' => 'harga poin',
            'min_level' => 'level minimum',
        ];
    }

    public function fillFromProduct(Product $product): void
    {
        $this->productId = $product->id;
        $this->category_id = (string) $product->category_id;
        $this->name = $product->name;
        $this->description = $product->description ?? '';
        $this->price = (string) $product->price;
        $this->discount_price = $product->discount_price !== null ? (string) $product->discount_price : '';
        $this->image = null;
        $this->stock = (string) $product->stock;
        $this->is_redeemable = $product->is_redeemable;
        $this->point_price = $product->point_price !== null ? (string) $product->point_price : '';
        $this->min_level = $product->min_level?->value ?? 'bronze';
    }

    public function resetForm(): void
    {
        $this->reset();
    }
}
