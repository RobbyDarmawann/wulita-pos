<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Models\Member;
use Closure;
use Livewire\Form;

class MemberRegistrationForm extends Form
{
    public string $name = '';

    public string $phone = '';

    public string $password = '';

    public function normalize(): void
    {
        $this->name = trim($this->name);
        $this->phone = trim($this->phone);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'bail',
                'required',
                'string',
                'regex:/^[0-9]+$/',
                'min:9',
                'max:20',
                $this->uniquePhoneRule(),
            ],
            'password' => ['required', 'string', 'min:6', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama member wajib diisi.',
            'name.max' => 'Nama member paling banyak 100 karakter.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka tanpa spasi atau tanda hubung.',
            'phone.min' => 'Nomor HP minimal 9 angka.',
            'phone.max' => 'Nomor HP paling banyak 20 angka.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi awal minimal 6 karakter.',
            'password.max' => 'Kata sandi awal paling banyak 255 karakter.',
        ];
    }

    public function resetForm(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    private function uniquePhoneRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            $existing = Member::query()->select(['id', 'name', 'phone'])->where('phone', $value)->first();

            if ($existing !== null) {
                $fail(
                    "Nomor HP {$existing->phone} sudah terdaftar atas nama {$existing->name}. "
                    . 'Gunakan nomor HP lain.',
                );
            }
        };
    }
}
