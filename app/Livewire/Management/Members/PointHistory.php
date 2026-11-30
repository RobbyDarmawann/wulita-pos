<?php

namespace App\Livewire\Management\Members;

use App\Models\Member;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Riwayat Poin Member')]
class PointHistory extends Component
{
    use WithPagination;

    #[Locked]
    public int $targetMemberId = 0;

    public function mount(Member $member): void
    {
        $this->authorize('view', $member);
        $this->targetMemberId = $member->id;
    }

    public function render(): View
    {
        $this->authorize('viewAny', Member::class);
        $member = Member::query()->findOrFail($this->targetMemberId);
        $this->authorize('view', $member);

        $histories = $member->pointHistories()
            ->select(['id', 'transaction_id', 'redemption_id', 'amount', 'description', 'created_at'])
            ->with(['transaction:id,code', 'redemption:id,code'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.management.members.point-history', [
            'member' => $member,
            'histories' => $histories,
        ]);
    }
}
