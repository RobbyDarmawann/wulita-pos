<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Concerns;

// Aturan & pesan validasi foto bersama K11; dipakai CategoryForm & ProductForm.
trait ValidatesImage
{
    protected function imageRules(): array
    {
        return ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp'];
    }

    protected function imageMessages(): array
    {
        return [
            'image.max' => 'Ukuran foto maksimal 2 MB.',
            'image.mimes' => 'Foto harus berupa JPG, PNG, atau WebP.',
            'image.extensions' => 'Ekstensi foto harus .jpg, .png, atau .webp.',
        ];
    }
}
