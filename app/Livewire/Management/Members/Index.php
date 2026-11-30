<?php

namespace App\Livewire\Management\Members;

use App\Actions\Security\ThrottleSensitiveSearch;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $searchInput = '';

    #[Locked]
    public string $appliedSearch = '';

    public bool $showRegisterForm = false;

    #[Locked]
    public ?string $successMessage = null;

    public function openRegisterForm(): void
    {
        $this->authorize('create', Member::class);
        $this->showRegisterForm = true;
        $this->successMessage = null;
    }

    #[On('register-member-cancelled')]
    public function closeRegisterForm(): void
    {
        $this->authorize('create', Member::class);
        $this->showRegisterForm = false;
    }

    #[On('member-registered')]
    public function handleMemberRegistered(int $memberId): void
    {
        $this->authorize('create', Member::class);
        $member = Member::query()->select(['id', 'name', 'phone', 'member_code'])->findOrFail($memberId);

        $this->showRegisterForm = false;
        $this->successMessage = "Member \"{$member->name}\" ({$member->phone}) berhasil didaftarkan "
            . "dengan kode {$member->member_code}.";
        $this->resetPage();
    }

    public function applySearch(ThrottleSensitiveSearch $throttle): void
    {
        $this->authorize('viewAny', Member::class);
        $this->validate(
            ['searchInput' => ['nullable', 'string', 'max:100']],
            ['searchInput.max' => 'Kata kunci pencarian paling banyak 100 karakter.'],
        );

        $term = trim($this->searchInput);

        if ($term !== '') {
            $throttle->execute('member-search:' . Auth::id(), 'searchInput', 'member');
        }

        $this->appliedSearch = $term;
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        $this->authorize('viewAny', Member::class);
        $this->searchInput = '';
        $this->appliedSearch = '';
        $this->resetErrorBag('searchInput');
        $this->resetPage();
    }

    public function render(): View
    {
        $this->authorize('viewAny', Member::class);
        $term = $this->appliedSearch;

        $members = Member::query()
            ->select(['id', 'name', 'phone', 'member_code', 'level', 'points_balance', 'total_transactions'])
            ->when($term !== '', function ($query) use ($term): void {
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term . '%')
                        ->orWhere('phone', 'like', $term . '%')
                        ->orWhere('member_code', strtoupper($term));
                });
            })
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.management.members.index', [
            'members' => $members,
        ]);
    }
}
