<?php

namespace App\Livewire\Member;

use App\Models\Member;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::member')]
#[Title('Beranda Member')]
class Home extends Component
{
    public function render(): View
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');

        /** @var Member $member */
        $member = Auth::guard('member')->user();

        return view('livewire.member.home', [
            'member' => $member,
            'progressText' => $member->level->progressText($member->total_transactions),
        ]);
    }
}
