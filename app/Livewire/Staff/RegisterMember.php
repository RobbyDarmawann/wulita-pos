<?php

namespace App\Livewire\Staff;

use App\Actions\Member\RegisterMember as RegisterMemberAction;
use App\Livewire\Forms\MemberRegistrationForm;
use App\Models\Member;
use App\Services\CashierMemberSelection;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class RegisterMember extends Component
{
    public MemberRegistrationForm $form;

    public bool $compact = false;

    public function mount(bool $compact = false): void
    {
        $this->authorize('create', Member::class);
        $this->compact = $compact;
    }

    public function save(
        RegisterMemberAction $action,
        CashierMemberSelection $selection,
    ): void {
        $this->authorize('create', Member::class);
        $this->form->normalize();
        $validated = $this->form->validate();

        $member = $action->execute($validated);

        if ($this->compact) {
            $selection->select($member);
        }

        $this->form->resetForm();
        $this->dispatch('member-registered', memberId: $member->id);
    }

    public function cancel(): void
    {
        $this->authorize('create', Member::class);
        $this->form->resetForm();

        $this->dispatch('register-member-cancelled');
    }

    public function render(): View
    {
        $this->authorize('create', Member::class);

        return view('livewire.staff.register-member');
    }
}
