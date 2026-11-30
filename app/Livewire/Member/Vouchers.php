<?php

namespace App\Livewire\Member;

use App\Actions\Loyalty\CancelRedemption;
use App\Actions\Loyalty\GenerateQrSvg;
use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\Redemption;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::member')]
#[Title('Voucher Saya')]
class Vouchers extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $cancellingVoucherId = null;

    #[Locked]
    public string $cancellingLabel = '';

    public ?string $successBanner = null;

    public ?string $errorBanner = null;

    public function promptCancel(int $redemptionId): void
    {
        $member = $this->authorizedMember();
        $redemption = Redemption::query()->with('product:id,name')->findOrFail($redemptionId);
        $this->authorizeForUser($member, 'cancel', $redemption);

        $this->cancellingVoucherId = $redemption->id;
        $this->cancellingLabel = "{$redemption->code} ({$redemption->product->name})";
        $this->dispatch('open-confirm-modal', name: 'batalkan-voucher');
    }

    public function cancelVoucher(int $redemptionId, CancelRedemption $cancelAction): void
    {
        $member = $this->authorizedMember();
        $redemption = Redemption::query()->findOrFail($redemptionId);
        $this->authorizeForUser($member, 'cancel', $redemption);

        $this->executeCancellation($redemption->id, $member, $cancelAction);
    }

    public function confirmCancel(CancelRedemption $cancelAction): void
    {
        $member = $this->authorizedMember();

        if ($this->cancellingVoucherId === null) {
            return;
        }

        $redemption = Redemption::query()->findOrFail($this->cancellingVoucherId);
        $this->authorizeForUser($member, 'cancel', $redemption);

        $this->executeCancellation($redemption->id, $member, $cancelAction);
    }

    public function render(GenerateQrSvg $qrGenerator): View
    {
        $member = $this->authorizedMember();

        $vouchers = Redemption::query()
            ->forMember($member)
            ->where('status', RedemptionStatus::Menunggu)
            ->select(['id', 'code', 'member_id', 'product_id', 'variant_id', 'points_spent', 'status', 'created_at'])
            ->with(['product:id,name,image', 'variant:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $qrCodes = [];
        foreach ($vouchers as $voucher) {
            $qrCodes[$voucher->id] = $qrGenerator->execute($voucher->code);
        }

        return view('livewire.member.vouchers', [
            'member' => $member,
            'vouchers' => $vouchers,
            'qrCodes' => $qrCodes,
        ]);
    }

    private function executeCancellation(
        int $redemptionId,
        Member $member,
        CancelRedemption $cancelAction,
    ): void {
        $this->errorBanner = null;

        try {
            $cancelled = $cancelAction->execute($redemptionId, $member);
            $this->successBanner = "Voucher {$cancelled->code} berhasil dibatalkan. Saldo poin tidak berubah.";
        } catch (DomainException $exception) {
            $this->errorBanner = $exception->getMessage();
        }

        $this->cancellingVoucherId = null;
        $this->cancellingLabel = '';
        $this->dispatch('close-confirm-modal');
    }

    private function authorizedMember(): Member
    {
        /** @var Member|null $actor */
        $actor = Auth::guard('member')->user();
        $this->authorizeForUser($actor, 'viewAnyForMember', Redemption::class);

        return Member::query()->findOrFail($actor->id);
    }
}
