<?php

namespace App\Livewire\Cashier;

use App\Actions\Security\ThrottleSensitiveSearch;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\CashierMemberSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class MemberPicker extends Component
{
    public string $phoneInput = '';

    #[Locked]
    public ?string $notFoundPhone = null;

    public function searchByPhone(
        ThrottleSensitiveSearch $throttle,
        CashierMemberSelection $selection,
    ): void {
        $this->authorize('create', Transaction::class);
        $this->notFoundPhone = null;
        $phone = $this->validatePhoneInput();

        // Pencarian member per nomor HP dibatasi 30/menit per kasir di dalam aksi (K12).
        $throttle->execute('cashier-member-search:' . Auth::id(), 'phoneInput', 'member');

        $member = Member::query()
            ->select(['id', 'name', 'phone', 'level', 'points_balance'])
            ->where('phone', $phone)
            ->first();

        if ($member === null) {
            $this->notFoundPhone = $phone;

            return;
        }

        $selection->select($member);
        $this->phoneInput = '';
    }

    public function detachMember(CashierMemberSelection $selection): void
    {
        $this->authorize('create', Transaction::class);
        $selection->clear();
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
}
