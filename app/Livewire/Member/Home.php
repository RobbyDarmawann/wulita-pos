<?php

namespace App\Livewire\Member;

use App\Actions\Loyalty\GenerateQrSvg;
use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\Redemption;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::member')]
#[Title('Beranda Member')]
class Home extends Component
{
    public function render(GenerateQrSvg $qrGenerator): View
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'access-member-area');

        /** @var Member $actor */
        $actor = Auth::guard('member')->user();
        $member = Member::query()->findOrFail($actor->id);
        $waitingQuery = Redemption::query()
            ->forMember($member)
            ->where('status', RedemptionStatus::Menunggu);

        return view('livewire.member.home', [
            'member' => $member,
            'memberQrSvg' => $qrGenerator->execute($member->member_code, 168),
            'progressText' => $member->level->progressText($member->total_transactions),
            'waitingCount' => (clone $waitingQuery)->count(),
            'waitingVouchers' => $this->loadWaitingVouchers($waitingQuery),
        ]);
    }

    /**
     * @param  Builder<Redemption>  $query
     * @return Collection<int, Redemption>
     */
    private function loadWaitingVouchers(Builder $query): Collection
    {
        return $query
            ->select(['id', 'code', 'member_id', 'product_id', 'variant_id', 'points_spent', 'status', 'created_at'])
            ->with(['product:id,name', 'variant:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }
}
