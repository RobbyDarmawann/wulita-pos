<?php

namespace App\Livewire\Member;

use App\Actions\Member\BuildMemberPointLedger;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::member')]
#[Title('Riwayat Poin')]
class Points extends Component
{
    use WithPagination;

    public function render(BuildMemberPointLedger $ledgerBuilder): View
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');

        /** @var Member $actor */
        $actor = Auth::guard('member')->user();
        $member = Member::query()->findOrFail($actor->id);
        $ledger = $ledgerBuilder->execute($member, 15);

        return view('livewire.member.points', [
            'member' => $member,
            'histories' => $ledger['paginator'],
            'runningBalances' => $ledger['runningBalances'],
        ]);
    }
}
