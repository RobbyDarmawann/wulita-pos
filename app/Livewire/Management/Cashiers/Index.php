<?php

declare(strict_types=1);

namespace App\Livewire\Management\Cashiers;

use App\Actions\Staff\CreateCashierAccount;
use App\Actions\Staff\SetCashierActiveStatus;
use App\Livewire\Forms\CreateCashierForm;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Akun Kasir')]
class Index extends Component
{
    use WithPagination;

    public CreateCashierForm $form;

    public bool $showCreateForm = false;

    #[Locked]
    public ?int $deactivatingId = null;

    #[Locked]
    public ?string $deactivatingLabel = null;

    #[Locked]
    public ?string $successMessage = null;

    #[Locked]
    public ?string $errorMessage = null;

    public function openCreateForm(): void
    {
        $this->authorize('create', User::class);
        $this->clearAlerts();
        $this->form->resetForm();
        $this->showCreateForm = true;
    }

    public function cancelCreate(): void
    {
        $this->authorize('create', User::class);
        $this->clearAlerts();
        $this->form->resetForm();
        $this->showCreateForm = false;
    }

    public function createCashier(CreateCashierAccount $action): void
    {
        $this->authorize('create', User::class);
        $this->clearAlerts();
        $this->form->normalize();
        $validated = $this->form->validate();

        try {
            $cashier = $action->execute($validated);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->form->resetForm();
        $this->showCreateForm = false;
        $this->successMessage = "Akun kasir \"{$cashier->name}\" ({$cashier->username}) berhasil ditambahkan "
            . 'dan siap digunakan untuk masuk.';
        $this->resetPage();
    }

    public function confirmDeactivate(int $targetId): void
    {
        $this->authorize('viewAny', User::class);
        $this->clearAlerts();
        $cashier = $this->resolveTargetUser($targetId);
        $this->authorize('toggleActive', $cashier);

        $this->deactivatingId = $cashier->id;
        $this->deactivatingLabel = "\"{$cashier->name}\" ({$cashier->username})";
        $this->dispatch('open-confirm-modal', name: 'deactivate-cashier');
    }

    public function deactivateCashier(SetCashierActiveStatus $action): void
    {
        $this->authorize('viewAny', User::class);
        $this->clearAlerts();
        $cashier = $this->resolveTargetUser($this->deactivatingId);
        $this->authorize('toggleActive', $cashier);

        try {
            $updated = $action->execute($cashier, false, $this->authenticatedOwner());
            $this->successMessage = "Akun kasir \"{$updated->name}\" ({$updated->username}) berhasil dinonaktifkan.";
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
        } finally {
            $this->deactivatingId = null;
            $this->deactivatingLabel = null;
            $this->dispatch('close-confirm-modal');
        }
    }

    public function activateCashier(int $targetId, SetCashierActiveStatus $action): void
    {
        $this->authorize('viewAny', User::class);
        $this->clearAlerts();
        $cashier = $this->resolveTargetUser($targetId);
        $this->authorize('toggleActive', $cashier);

        try {
            $updated = $action->execute($cashier, true, $this->authenticatedOwner());
            $this->successMessage = "Akun kasir \"{$updated->name}\" ({$updated->username}) "
                . 'berhasil diaktifkan kembali.';
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function render(): View
    {
        $this->authorize('viewAny', User::class);

        $cashiers = User::query()
            ->cashiers()
            ->select(['id', 'name', 'username', 'role', 'is_active', 'created_at'])
            ->withExists(['shifts as has_open_shift' => fn (Builder $query) => $query->open()])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.management.cashiers.index', [
            'cashiers' => $cashiers,
        ]);
    }

    private function resolveTargetUser(?int $targetId): User
    {
        Validator::make(
            ['targetId' => $targetId],
            ['targetId' => ['required', 'integer', 'min:1', 'exists:users,id']],
            [
                'targetId.required' => 'Akun kasir yang dipilih tidak ditemukan.',
                'targetId.min' => 'Akun kasir yang dipilih tidak ditemukan.',
                'targetId.exists' => 'Akun kasir yang dipilih tidak ditemukan.',
            ],
        )->validate();

        return User::query()->findOrFail($targetId);
    }

    private function authenticatedOwner(): User
    {
        $actor = Auth::guard('web')->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }

    private function clearAlerts(): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;
    }
}
