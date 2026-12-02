<?php

namespace App\Livewire\Cashier;

use App\Actions\Security\ThrottleSensitiveSearch;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\CashierMemberSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class MemberPicker extends Component
{
    public string $phoneInput = '';

    #[Locked]
    public ?string $notFoundPhone = null;

    #[Locked]
    public bool $changingMember = false;

    public function searchByPhone(
        ThrottleSensitiveSearch $throttle,
        CashierMemberSelection $selection,
    ): void {
        $this->authorize('create', Transaction::class);
        $this->notFoundPhone = null;
        $this->resetErrorBag('memberCode');
        $phone = $this->validatePhoneInput();

        // Pencarian member per nomor HP dibatasi 30/menit per kasir di dalam aksi (K12).
        $throttle->execute('cashier-member-search:' . Auth::id(), 'phoneInput', 'member');

        if (! $this->findAndAttachMember('phone', $phone, $selection)) {
            $this->notFoundPhone = $phone;
        }
    }

    public function attachByQrCode(
        string $scannedCode,
        ThrottleSensitiveSearch $throttle,
        CashierMemberSelection $selection,
    ): void {
        $this->authorize('create', Transaction::class);
        $this->notFoundPhone = null;
        $this->resetValidation();
        $code = $this->validateScannedMemberCode($scannedCode);

        // Hasil pindai QR diperlakukan sebagai input pengguna: divalidasi & dibatasi 30/menit (K3, K12).
        $throttle->execute('cashier-member-search:' . Auth::id(), 'memberCode', 'member');

        if (! $this->findAndAttachMember('member_code', $code, $selection)) {
            $this->addError('memberCode', "Kode member {$code} tidak ditemukan.");
        }
    }

    public function startChangeMember(): void
    {
        $this->authorize('create', Transaction::class);
        $this->changingMember = true;
        $this->notFoundPhone = null;
        $this->resetValidation();
    }

    public function cancelChangeMember(): void
    {
        $this->authorize('create', Transaction::class);
        $this->changingMember = false;
        $this->phoneInput = '';
        $this->notFoundPhone = null;
        $this->resetValidation();
    }

    public function detachMember(CashierMemberSelection $selection): void
    {
        $this->authorize('create', Transaction::class);
        $selection->clear();
        $this->changingMember = false;
        $this->notFoundPhone = null;
        $this->resetValidation();
    }

    public function openRegisterModal(): void
    {
        $this->authorize('create', Member::class);
        $this->dispatch('open-confirm-modal', name: 'daftar-member-kasir');
    }

    #[On('member-registered')]
    public function handleMemberRegistered(): void
    {
        $this->authorize('create', Transaction::class);
        $this->changingMember = false;
        $this->notFoundPhone = null;
        $this->phoneInput = '';
        $this->dispatch('close-confirm-modal');
    }

    #[On('sale-completed')]
    #[On('new-sale')]
    public function resetPicker(CashierMemberSelection $selection): void
    {
        $this->authorize('create', Transaction::class);
        $selection->clear();
        $this->changingMember = false;
        $this->phoneInput = '';
        $this->notFoundPhone = null;
        $this->resetValidation();
    }

    public function render(CashierMemberSelection $selection): View
    {
        $this->authorize('create', Transaction::class);

        return view('livewire.cashier.member-picker', [
            'selectedMember' => $selection->current(),
        ]);
    }

    private function findAndAttachMember(
        string $column,
        string $value,
        CashierMemberSelection $selection,
    ): bool {
        $member = Member::query()
            ->select(['id', 'name', 'phone', 'level', 'points_balance'])
            ->where($column, $value)
            ->first();

        if ($member === null) {
            return false;
        }

        $selection->select($member);
        $this->changingMember = false;
        $this->phoneInput = '';

        return true;
    }

    private function validatePhoneInput(): string
    {
        $this->phoneInput = trim($this->phoneInput);

        $this->validate(
            ['phoneInput' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:9', 'max:20']],
            [
                'phoneInput.required' => 'Masukkan nomor HP member yang ingin dicari.',
                'phoneInput.regex' => 'Nomor HP hanya boleh berisi angka.',
                'phoneInput.min' => 'Nomor HP minimal 9 angka.',
                'phoneInput.max' => 'Nomor HP paling banyak 20 angka.',
            ],
        );

        return $this->phoneInput;
    }

    private function validateScannedMemberCode(string $rawCode): string
    {
        $normalized = strtoupper(trim($rawCode));

        Validator::make(
            ['memberCode' => $normalized],
            ['memberCode' => ['required', 'string', 'max:20', 'regex:/^WLT-[A-Z0-9]{6}$/']],
            [
                'memberCode.required' => 'Kode QR member kosong. Arahkan ulang kamera atau ketik nomor HP.',
                'memberCode.max' => 'Format kode QR member tidak dikenali. Gunakan QR resmi Wulita (WLT-XXXXXX).',
                'memberCode.regex' => 'Format kode QR member tidak dikenali. Gunakan QR resmi Wulita (WLT-XXXXXX).',
            ],
        )->validate();

        return $normalized;
    }
}
