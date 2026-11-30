<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Models\Member;
use App\Support\MemberRegistrationRules;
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
        $rules = MemberRegistrationRules::baseRules();
        $rules['phone'][] = $this->uniquePhoneRule();

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return MemberRegistrationRules::baseMessages('Kata sandi awal');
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
