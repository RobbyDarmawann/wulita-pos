<?php

namespace App\Livewire\Cashier;

use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ReceiptModal extends Component
{
    public bool $reprintMode = false;

    #[Locked]
    public ?int $transactionId = null;

    public function mount(bool $reprintMode = false): void
    {
        $this->authorize('viewAny', Transaction::class);
        $this->reprintMode = $reprintMode;
    }

    #[On('sale-completed')]
    #[On('show-receipt')]
    public function openReceipt(int $transactionId): void
    {
        $transaction = Transaction::query()->findOrFail($transactionId);
        $this->authorize('view', $transaction);

        $this->transactionId = $transaction->id;
        $this->dispatch('open-confirm-modal', name: 'struk-transaksi');
    }

    public function startNewSale(): void
    {
        $this->authorize('viewAny', Transaction::class);
        $this->transactionId = null;
        $this->dispatch('close-confirm-modal');

        if (! $this->reprintMode) {
            $this->dispatch('new-sale');
            $this->dispatch('focus-product-search');
        }
    }

    public function render(): View
    {
        $this->authorize('viewAny', Transaction::class);
        $transaction = $this->loadAuthorizedTransaction();

        return view('livewire.cashier.receipt-modal', [
            'transaction' => $transaction,
        ]);
    }

    private function loadAuthorizedTransaction(): ?Transaction
    {
        if ($this->transactionId === null) {
            return null;
        }

        $transaction = Transaction::query()
            ->with(['cashier:id,name', 'member:id,name,phone', 'items'])
            ->find($this->transactionId);

        if ($transaction === null) {
            return null;
        }

        $this->authorize('view', $transaction);

        return $transaction;
    }
}
