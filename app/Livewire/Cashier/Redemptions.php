<?php

namespace App\Livewire\Cashier;

use App\Actions\Loyalty\CreateRedemption;
use App\Actions\Loyalty\ProcessRedemption;
use App\Actions\Security\ThrottleSensitiveSearch;
use App\Enums\RedemptionStatus;
use App\Livewire\Concerns\ValidatesRedemptionInputs;
use App\Models\Member;
use App\Models\Product;
use App\Models\Redemption;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::cashier')]
#[Title('Penukaran Poin')]
class Redemptions extends Component
{
    use ValidatesRedemptionInputs;

    public string $voucherCodeInput = '';

    public string $phoneInput = '';

    /** @var array<int, string> */
    public array $selectedVariants = [];

    #[Locked]
    public ?int $activeRedemptionId = null;

    #[Locked]
    public ?int $selectedMemberKey = null;

    public ?string $successBanner = null;

    public ?string $errorBanner = null;

    public function lookupVoucher(ThrottleSensitiveSearch $throttle): void
    {
        $this->authorize('process', Redemption::class);
        $this->successBanner = $this->errorBanner = null;
        $code = $this->validateVoucherCodeInput();

        // Pencarian kode voucher dibatasi 30/menit per kasir di dalam aksi (K12).
        $throttle->execute('cashier-voucher-lookup:' . Auth::id(), 'voucherCodeInput', 'voucher');
        $redemption = Redemption::query()->where('code', $code)->first();

        if ($redemption === null || $redemption->status !== RedemptionStatus::Menunggu) {
            $msg = $redemption === null
                ? "Kode voucher {$code} tidak ditemukan."
                : "Voucher {$redemption->code} berstatus {$redemption->status->label()} dan tidak dapat diproses.";
            $this->addError('voucherCodeInput', $msg);

            return;
        }

        $this->activeRedemptionId = $redemption->id;
        $this->voucherCodeInput = '';
    }

    public function searchMember(ThrottleSensitiveSearch $throttle): void
    {
        $this->authorize('create', Redemption::class);
        $this->successBanner = $this->errorBanner = null;
        $phone = $this->validateMemberPhoneInput();

        // Pencarian member per nomor HP dibatasi 30/menit per kasir di dalam aksi (K12).
        $throttle->execute('cashier-redemption-member:' . Auth::id(), 'phoneInput', 'member');
        $member = Member::query()->select(['id'])->where('phone', $phone)->first();

        if ($member === null) {
            $this->selectedMemberKey = null;
            $this->addError('phoneInput', "Member dengan nomor HP {$phone} tidak ditemukan.");

            return;
        }

        $this->selectedMemberKey = $member->id;
        $this->phoneInput = '';
    }

    public function clearSelectedMember(): void
    {
        $this->authorize('create', Redemption::class);
        $this->selectedMemberKey = null;
        $this->selectedVariants = [];
        $this->resetValidation();
    }

    public function initiateDirectRedemption(int $productId, CreateRedemption $createAction): void
    {
        $this->authorize('create', Redemption::class);
        $this->successBanner = $this->errorBanner = null;

        if ($this->selectedMemberKey === null) {
            $this->errorBanner = 'Cari dan pilih member terlebih dahulu.';

            return;
        }

        $variantId = $this->validateVariantId($productId);
        $member = Member::query()->findOrFail($this->selectedMemberKey);

        try {
            $this->activeRedemptionId = $createAction->execute($member, $productId, $variantId)->id;
        } catch (DomainException $exception) {
            $this->errorBanner = $exception->getMessage();
        }
    }

    public function clearActiveRedemption(): void
    {
        $this->authorize('process', Redemption::class);
        $this->activeRedemptionId = null;
        $this->errorBanner = null;
    }

    public function processActiveRedemption(ProcessRedemption $processAction): void
    {
        $this->authorize('process', Redemption::class);
        $this->successBanner = $this->errorBanner = null;

        if ($this->activeRedemptionId === null) {
            return;
        }

        /** @var User $cashier */
        $cashier = Auth::guard('web')->user();

        try {
            $processed = $processAction->execute($this->activeRedemptionId, $cashier);
            $this->activeRedemptionId = $this->selectedMemberKey = null;
            $this->selectedVariants = [];
            $this->successBanner =
                "Penukaran voucher {$processed->code} ({$processed->points_spent} poin) berhasil diproses.";
        } catch (DomainException $exception) {
            $this->errorBanner = $exception->getMessage();
        }
    }

    public function render(): View
    {
        $this->authorize('viewAny', Redemption::class);
        $activeRedemption = $this->activeRedemptionId !== null
            ? Redemption::query()->with(['member', 'product', 'variant'])->find($this->activeRedemptionId)
            : null;
        $selectedMember = $this->selectedMemberKey !== null
            ? Member::query()->find($this->selectedMemberKey)
            : null;

        return view('livewire.cashier.redemptions', [
            'activeRedemption' => $activeRedemption,
            'selectedMember' => $selectedMember,
            'eligibleProducts' => $selectedMember ? $this->loadEligibleProducts($selectedMember) : collect(),
        ]);
    }

    /** @return Collection<int, Product> */
    private function loadEligibleProducts(Member $member): Collection
    {
        return Product::query()
            ->where('is_redeemable', true)
            ->where('point_price', '<=', $member->points_balance)
            ->select(['id', 'name', 'image', 'stock', 'point_price', 'min_level'])
            ->with('variants:id,product_id,name,stock')
            ->orderBy('point_price')
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $p): bool => $member->level->meets($p->min_level) && $p->totalStock() > 0)
            ->values();
    }
}
