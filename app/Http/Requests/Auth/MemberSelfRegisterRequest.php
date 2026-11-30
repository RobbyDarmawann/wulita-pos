<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Support\MemberRegistrationRules;
use Illuminate\Foundation\Http\FormRequest;

// Menormalisasi dan memvalidasi formulir pendaftaran mandiri member sebelum masuk ke Action (K3).
class MemberSelfRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if (is_string($this->name)) {
            $merged['name'] = trim($this->name);
        }

        if (is_string($this->phone)) {
            $merged['phone'] = trim($this->phone);
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return MemberRegistrationRules::baseRules(confirmedPassword: true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return MemberRegistrationRules::baseMessages('Kata sandi');
    }
}
