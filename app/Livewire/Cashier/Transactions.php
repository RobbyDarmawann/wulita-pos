<?php

namespace App\Livewire\Cashier;

use App\Models\Member;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::cashier')]
#[Title('Transaksi')]
class Transactions extends Component
{
    public bool $showRegisterForm = false;

    #[Locked]
    public ?string $successMessage = null;

    public function openRegisterForm(): void
    {
        $this->authorize('access-cashier-area');
        $this->authorize('create', Member::class);
        $this->showRegisterForm = true;
        $this->successMessage = null;
    }

    #[On('register-member-cancelled')]
    public function closeRegisterForm(): void
    {
        $this->authorize('access-cashier-area');
        $this->showRegisterForm = false;
    }

    #[On('member-registered')]
    public function handleMemberRegistered(int $memberId): void
    {
        $this->authorize('access-cashier-area');
        $this->authorize('create', Member::class);
        $member = Member::query()->select(['id', 'name', 'phone', 'member_code'])->findOrFail($memberId);

        $this->showRegisterForm = false;
        $this->successMessage = "Member \"{$member->name}\" ({$member->phone}) berhasil didaftarkan "
            . "dengan kode {$member->member_code}.";
    }

    public function render(): View
    {
        $this->authorize('access-cashier-area');

        return view('livewire.cashier.transactions');
    }
}
