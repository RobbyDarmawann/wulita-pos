{{-- Satu tampilan paginasi: $items->links('components.ui.pagination') atau paginationView() di Livewire. --}}
@php($inLivewire = \Livewire\Livewire::current() !== null)
@php($pageName = $paginator->getPageName())

@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        @if (method_exists($paginator, 'total'))
            <p class="text-sm text-wulita-text-secondary">
                {{ __('pagination.showing', [
                    'first' => $paginator->firstItem(),
                    'last' => $paginator->lastItem(),
                    'total' => $paginator->total(),
                ]) }}
            </p>
        @endif
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <x-ui.button variant="secondary" disabled>{{ __('pagination.previous') }}</x-ui.button>
            @elseif ($inLivewire)
                <x-ui.button variant="secondary" wire:click="previousPage('{{ $pageName }}')" target="previousPage">
                    {{ __('pagination.previous') }}
                </x-ui.button>
            @else
                <x-ui.button variant="secondary" :href="$paginator->previousPageUrl()" rel="prev">
                    {{ __('pagination.previous') }}
                </x-ui.button>
            @endif

            @if (! $paginator->hasMorePages())
                <x-ui.button variant="secondary" disabled>{{ __('pagination.next') }}</x-ui.button>
            @elseif ($inLivewire)
                <x-ui.button variant="secondary" wire:click="nextPage('{{ $pageName }}')" target="nextPage">
                    {{ __('pagination.next') }}
                </x-ui.button>
            @else
                <x-ui.button variant="secondary" :href="$paginator->nextPageUrl()" rel="next">
                    {{ __('pagination.next') }}
                </x-ui.button>
            @endif
        </div>
    </nav>
@endif
