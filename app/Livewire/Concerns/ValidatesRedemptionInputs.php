<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Validator;

// Memusatkan validasi kode voucher, nomor HP, dan varian agar komponen penukaran tetap tipis (K3, Bagian 6).
trait ValidatesRedemptionInputs
{
    protected function validateVariantId(int $productId): ?int
    {
        $raw = $this->selectedVariants[$productId] ?? null;
        $data = Validator::make(
            ['product_id' => $productId, 'variant_id' => $raw !== '' ? $raw : null],
            ['product_id' => ['required', 'integer', 'min:1'], 'variant_id' => ['nullable', 'integer', 'min:1']],
            ['product_id.min' => 'Pilihan produk tidak sah.', 'variant_id.integer' => 'Pilihan varian tidak sah.'],
        )->validate();

        return $data['variant_id'] !== null ? (int) $data['variant_id'] : null;
    }

    protected function validateVoucherCodeInput(): string
    {
        $this->voucherCodeInput = strtoupper(trim($this->voucherCodeInput));
        $this->validate(
            ['voucherCodeInput' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/']],
            [
                'voucherCodeInput.required' => 'Masukkan kode voucher penukaran.',
                'voucherCodeInput.max' => 'Kode voucher paling banyak 20 karakter.',
                'voucherCodeInput.regex' => 'Kode voucher hanya boleh berisi huruf, angka, dan tanda hubung.',
            ],
        );

        return $this->voucherCodeInput;
    }

    protected function validateMemberPhoneInput(): string
    {
        $this->phoneInput = trim($this->phoneInput);
        $this->validate(
            ['phoneInput' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:9', 'max:20']],
            [
                'phoneInput.required' => 'Masukkan nomor HP member.',
                'phoneInput.regex' => 'Nomor HP hanya boleh berisi angka.',
                'phoneInput.min' => 'Nomor HP minimal 9 angka.',
                'phoneInput.max' => 'Nomor HP paling banyak 20 angka.',
            ],
        );

        return $this->phoneInput;
    }
}
