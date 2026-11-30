<?php

namespace App\Livewire\Member;

use App\Actions\Loyalty\CreateRedemption;
use App\Enums\RedemptionStatus;
use App\Livewire\Concerns\ValidatesRedemptionInputs;
use App\Models\Member;
use App\Models\Product;
use App\Models\Redemption;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::member')]
#[Title('Penukaran Poin')]
class Redemptions extends Component
{
    use ValidatesRedemptionInputs;
    use WithPagination;

    /** @var array<int, string> */
    public array $selectedVariants = [];

    public ?string $errorBanner = null;

    public function createVoucher(int $productId, CreateRedemption $createAction): void
    {
        $member = $this->authorizedMember();
        $this->errorBanner = null;
        $variantId = $this->validateVariantId($productId);

        try {
            $redemption = $createAction->execute($member, $productId, $variantId);
        } catch (DomainException $exception) {
            $this->errorBanner = $exception->getMessage();

            return;
        }

        session()->flash(
            'voucher_created',
            "Voucher {$redemption->code} berhasil dibuat. Saldo poin baru dipotong saat kasir memprosesnya.",
        );
        $this->redirectRoute('member.voucher');
    }

    public function render(): View
    {
        $member = $this->authorizedMember();

        $products = Product::query()
            ->where('is_redeemable', true)
            ->select(['id', 'category_id', 'name', 'image', 'stock', 'point_price', 'min_level'])
            ->with(['category:id,name', 'variants:id,product_id,name,stock'])
            ->orderBy('point_price')
            ->orderBy('name')
            ->paginate(12);

        $waitingCount = Redemption::query()
            ->forMember($member)
            ->where('status', RedemptionStatus::Menunggu)
            ->count();

        return view('livewire.member.redemptions', [
            'member' => $member,
            'products' => $products,
            'waitingCount' => $waitingCount,
        ]);
    }

    private function authorizedMember(): Member
    {
        /** @var Member|null $actor */
        $actor = Auth::guard('member')->user();
        $this->authorizeForUser($actor, 'createByMember', Redemption::class);

        return Member::query()->findOrFail($actor->id);
    }
}
