<?php

namespace App\Livewire\Staff;

use App\Actions\Member\RegisterMember as RegisterMemberAction;
use App\Livewire\Forms\MemberRegistrationForm;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class RegisterMember extends Component
{
    public MemberRegistrationForm $form;

    public function mount(): void
    {
        $this->authorize('create', Member::class);
    }

    public function save(RegisterMemberAction $action): void
    {
        $this->authorize('create', Member::class);
        $this->form->normalize();
        $validated = $this->form->validate();

        $member = $action->execute($validated);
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
