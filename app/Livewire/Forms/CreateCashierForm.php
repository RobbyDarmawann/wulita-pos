<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use Illuminate\Validation\Rule;
use Livewire\Form;

class CreateCashierForm extends Form
{
    public string $name = '';

    public string $username = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function normalize(): void
    {
        $this->name = trim($this->name);
        // Username staf dipaksa huruf kecil dan diawali huruf agar tidak pernah berbenturan dengan nomor HP member.
        $this->username = strtolower(trim($this->username));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => [
                'bail',
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z][a-z0-9._-]*$/',
                Rule::unique('users', 'username'),
            ],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kasir wajib diisi.',
            'name.min' => 'Nama kasir minimal 2 karakter.',
            'name.max' => 'Nama kasir paling banyak 100 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username paling banyak 50 karakter.',
            'username.regex' => 'Username harus diawali huruf dan hanya boleh berisi huruf kecil, angka, titik, '
                . 'garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah dipakai oleh akun staf lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi paling banyak 255 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ];
    }

    public function resetForm(): void
    {
        $this->reset();
        $this->resetValidation();
    }
}
