<?php

namespace App\Livewire\Cashier;

use App\Actions\Shift\CloseShift;
use App\Actions\Shift\OpenShift;
use App\Models\Shift;
use App\Models\User;
use App\Services\ShiftService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::cashier')]
#[Title('Shift Kasir')]
class Shifts extends Component
{
    use WithPagination;

    #[Locked]
    public ?string $successMessage = null;

    #[Locked]
    public ?string $errorMessage = null;

    public function openShift(OpenShift $action): void
    {
        $this->authorize('create', Shift::class);
        $this->clearMessages();

        /** @var User $cashier */
        $cashier = Auth::guard('web')->user();

        try {
            $shift = $action->execute($cashier);
            $this->successMessage = 'Shift kerja berhasil dibuka pada pukul '
                . $shift->opened_at->format('H:i') . ' WITA.';
            $this->resetPage();
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function confirmCloseShift(ShiftService $shiftService): void
    {
        $this->authorize('viewAny', Shift::class);
        $this->clearMessages();

        $shift = $shiftService->activeShiftFor();

        if ($shift === null) {
            $this->errorMessage = 'Tidak ada shift terbuka yang dapat ditutup saat ini.';

            return;
        }

        $this->authorize('close', $shift);
        $this->dispatch('open-confirm-modal', name: 'close-shift');
    }

    public function closeShift(CloseShift $action): void
    {
        $this->authorize('viewAny', Shift::class);
        $this->clearMessages();

        /** @var User $cashier */
        $cashier = Auth::guard('web')->user();

        try {
            $shift = $action->execute($cashier);
            $this->successMessage = 'Shift kerja berhasil ditutup pada pukul '
                . $shift->closed_at->format('H:i') . ' WITA.';
            $this->dispatch('close-confirm-modal');
            $this->resetPage();
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('close-confirm-modal');
        }
    }

    public function render(ShiftService $shiftService): View
    {
        $this->authorize('viewAny', Shift::class);

        /** @var User $cashier */
        $cashier = Auth::guard('web')->user();

        return view('livewire.cashier.shifts', [
            'activeShift' => $shiftService->activeShiftFor($cashier),
            'shifts' => Shift::query()
                ->forCashier($cashier)
                ->select(['id', 'user_id', 'opened_at', 'closed_at'])
                ->orderByDesc('opened_at')
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    private function clearMessages(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;
    }
}
