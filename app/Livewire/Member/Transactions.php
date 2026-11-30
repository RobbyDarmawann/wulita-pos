<?php

namespace App\Livewire\Member;

use App\Models\Member;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::member')]
#[Title('Riwayat Transaksi')]
class Transactions extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $expandedTransactionId = null;

    public function updatingPage(): void
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'viewAnyForMember', Transaction::class);
        $this->expandedTransactionId = null;
    }

    public function toggleDetail(int $transactionId): void
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'viewAnyForMember', Transaction::class);
        $this->validateTransactionId($transactionId);

        $member = $this->currentMember();
        $transaction = Transaction::query()->findOrFail($transactionId);
        $this->authorizeForUser($member, 'viewForMember', $transaction);

        $this->expandedTransactionId = $this->expandedTransactionId === $transaction->id
            ? null
            : $transaction->id;
    }

    public function render(): View
    {
        $this->authorizeForUser(Auth::guard('member')->user(), 'viewAnyForMember', Transaction::class);
        $member = $this->currentMember();

        $transactions = Transaction::query()
            ->forMember($member)
            ->select(['id', 'code', 'member_id', 'total', 'points_earned', 'payment_method', 'created_at'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.member.transactions', [
            'transactions' => $transactions,
            'selectedTransaction' => $this->loadSelectedTransaction($member),
        ]);
    }

    private function loadSelectedTransaction(Member $member): ?Transaction
    {
        if ($this->expandedTransactionId === null) {
            return null;
        }

        $cols = ['id', 'code', 'member_id', 'subtotal', 'total', 'payment_method', 'points_earned'];
        $transaction = Transaction::query()
            ->forMember($member)
            ->select([...$cols, 'created_at'])
            ->with('items:id,transaction_id,product_name,variant_name,price,qty,subtotal')
            ->find($this->expandedTransactionId);

        if ($transaction !== null) {
            $this->authorizeForUser($member, 'viewForMember', $transaction);
        }

        return $transaction;
    }

    private function validateTransactionId(int $transactionId): void
    {
        Validator::make(
            ['transactionId' => $transactionId],
            ['transactionId' => ['required', 'integer', 'min:1', 'exists:transactions,id']],
            [
                'transactionId.min' => 'Transaksi yang dipilih tidak ditemukan.',
                'transactionId.exists' => 'Transaksi yang dipilih tidak ditemukan.',
            ],
        )->validate();
    }

    private function currentMember(): Member
    {
        /** @var Member $actor */
        $actor = Auth::guard('member')->user();

        return Member::query()->findOrFail($actor->id);
    }
}
