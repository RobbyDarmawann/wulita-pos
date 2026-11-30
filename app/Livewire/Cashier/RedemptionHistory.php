<?php

namespace App\Livewire\Cashier;

use App\Enums\RedemptionStatus;
use App\Models\Redemption;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::cashier')]
#[Title('Riwayat Penukaran Poin')]
class RedemptionHistory extends Component
{
    use WithPagination;

    public function render(): View
    {
        $this->authorize('viewAny', Redemption::class);

        /** @var User $cashier */
        $cashier = Auth::guard('web')->user();

        $redemptions = Redemption::query()
            ->forCashier($cashier)
            ->where('status', RedemptionStatus::Terpakai)
            ->select(['id', 'code', 'member_id', 'product_id', 'variant_id', 'points_spent', 'status', 'processed_at'])
            ->with(['member:id,name,phone', 'product:id,name', 'variant:id,name'])
            ->orderByDesc('processed_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.cashier.redemption-history', [
            'redemptions' => $redemptions,
        ]);
    }
}
