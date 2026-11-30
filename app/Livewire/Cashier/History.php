<?php

namespace App\Livewire\Cashier;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::cashier')]
#[Title('Riwayat Transaksi')]
class History extends Component
{
    use WithPagination;

    public function showReceipt(int $transactionId): void
    {
        $transaction = Transaction::query()->findOrFail($transactionId);
        $this->authorize('view', $transaction);

        $this->dispatch('show-receipt', transactionId: $transaction->id)->to(ReceiptModal::class);
    }

    public function render(): View
    {
        $this->authorize('viewAny', Transaction::class);

        /** @var User $cashier */
        $cashier = Auth::guard('web')->user();

        $cols = ['id', 'code', 'user_id', 'member_id', 'total', 'points_earned', 'payment_method', 'status'];
        $transactions = Transaction::query()
            ->forCashier($cashier)
            ->select([...$cols, 'created_at'])
            ->with('member:id,name')
            ->withCount('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.cashier.history', [
            'transactions' => $transactions,
        ]);
    }
}
