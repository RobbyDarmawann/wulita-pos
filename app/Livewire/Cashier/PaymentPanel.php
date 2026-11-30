<?php

namespace App\Livewire\Cashier;

use App\Actions\Sale\CheckoutSale;
use App\Enums\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CashierMemberSelection;
use App\Services\SaleCalculator;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PaymentPanel extends Component
{
    private const CART_SESSION_KEY = 'kasir.keranjang';

    public string $paymentMethod = 'tunai';

    public string $amountPaidInput = '';

    #[Locked]
    public string $checkoutToken = '';

    #[Locked]
    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('create', Transaction::class);
        $this->checkoutToken = (string) Str::uuid();
    }

    public function chooseMethod(string $method): void
    {
        $this->authorize('create', Transaction::class);
        $this->errorMessage = null;

        if (in_array($method, ['tunai', 'qris'], true)) {
            $this->paymentMethod = $method;
            $this->resetValidation();
        }
    }

    #[On('cart-updated')]
    public function refreshTotals(): void
    {
        $this->authorize('create', Transaction::class);
        $this->errorMessage = null;
    }

    public function pay(CheckoutSale $checkout, CashierMemberSelection $selection): void
    {
        $this->authorize('create', Transaction::class);
        $this->errorMessage = null;

        $validated = $this->validatePaymentInput();
        $method = PaymentMethod::from($validated['paymentMethod']);
        $paid = $method === PaymentMethod::Tunai ? (int) $validated['amountPaidInput'] : null;
        /** @var User $cashier */
        $cashier = Auth::guard('web')->user();

        try {
            $items = array_values($this->storedItems());
            $tx = $checkout->execute($cashier, $items, $method, $paid, $selection->current(), $this->checkoutToken);
            $this->afterPaid($tx->id);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    #[On('new-sale')]
    public function resetPayment(): void
    {
        $this->authorize('create', Transaction::class);
        $this->paymentMethod = PaymentMethod::Tunai->value;
        $this->amountPaidInput = '';
        $this->errorMessage = null;
        $this->checkoutToken = (string) Str::uuid();
        $this->resetValidation();
    }

    public function render(SaleCalculator $calculator): View
    {
        $this->authorize('create', Transaction::class);
        $quote = $calculator->quote($this->storedItems());
        $total = $quote['total'];
        $paid = ctype_digit(trim($this->amountPaidInput)) ? (int) trim($this->amountPaidInput) : null;
        $preview = $calculator->previewChange($total, $paid);
        $isCash = $this->paymentMethod === PaymentMethod::Tunai->value;
        $canSubmit = $quote['lines'] !== [] && (! $isCash || ($paid !== null && $paid >= $total));

        return view('livewire.cashier.payment-panel', [
            'total' => $total,
            'isCash' => $isCash,
            'changeAmount' => $preview['change'],
            'shortfall' => $preview['shortfall'],
            'canSubmit' => $canSubmit,
        ]);
    }

    private function afterPaid(int $transactionId): void
    {
        $this->checkoutToken = (string) Str::uuid();
        $this->amountPaidInput = '';
        $this->paymentMethod = PaymentMethod::Tunai->value;
        $this->dispatch('sale-completed', transactionId: $transactionId);
    }

    /**
     * @return array{paymentMethod: string, amountPaidInput?: mixed}
     */
    private function validatePaymentInput(): array
    {
        $rules = [
            'paymentMethod' => ['required', Rule::in(['tunai', 'qris'])],
        ];

        if ($this->paymentMethod === PaymentMethod::Tunai->value) {
            $rules['amountPaidInput'] = ['required', 'integer', 'min:1', 'max:999999999'];
        }

        return $this->validate($rules, [
            'paymentMethod.in' => 'Pilih metode pembayaran Tunai atau QRIS.',
            'amountPaidInput.required' => 'Masukkan nominal uang tunai yang diterima dari pelanggan.',
            'amountPaidInput.integer' => 'Uang diterima harus berupa angka rupiah utuh.',
            'amountPaidInput.min' => 'Uang diterima minimal Rp1.',
            'amountPaidInput.max' => 'Nominal uang diterima melebihi batas wajar.',
        ]);
    }

    /**
     * @return array<string, array{product_id: int, variant_id: ?int, qty: int}>
     */
    private function storedItems(): array
    {
        $raw = session(self::CART_SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        $clean = [];

        foreach ($raw as $key => $row) {
            if (is_array($row) && isset($row['product_id'], $row['qty'])) {
                $clean[(string) $key] = [
                    'product_id' => (int) $row['product_id'],
                    'variant_id' => isset($row['variant_id']) ? (int) $row['variant_id'] : null,
                    'qty' => max(1, (int) $row['qty']),
                ];
            }
        }

        return $clean;
    }
}
