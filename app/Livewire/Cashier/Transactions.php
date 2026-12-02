<?php

namespace App\Livewire\Cashier;

use App\Models\Transaction;
use App\Services\ShiftService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::cashier', ['lockViewport' => true])]
#[Title('Transaksi')]
class Transactions extends Component
{
    public function render(ShiftService $shiftService): View
    {
        $this->authorize('create', Transaction::class);

        return view('livewire.cashier.transactions', [
            'activeShift' => $shiftService->activeShiftFor(),
        ]);
    }
}
