{{-- Satu tampilan paginasi: $items->links('components.ui.pagination') atau paginationView() di Livewire. --}}
@props([
    'paginator',
    'showNumbers' => false,
])

@php
    $inLivewire = \Livewire\Livewire::current() !== null;
    $pageName = $paginator->getPageName();
    $canNumber = $showNumbers && method_exists($paginator, 'lastPage');
    $pages = $canNumber
        ? \App\Support\PaginationNumbers::for($paginator->currentPage(), $paginator->lastPage())
        : [];
@endphp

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
        <div class="flex flex-wrap items-center gap-2">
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

            @foreach ($pages as $page)
                @if ($page === '...')
                    <span
                        aria-hidden="true"
                        class="inline-flex min-h-11 items-center px-1 text-sm text-wulita-text-secondary"
                    >…</span>
                @elseif ($page === $paginator->currentPage())
                    <span
                        aria-current="page"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg
                            bg-wulita-primary px-3 text-sm font-semibold text-wulita-surface
                            xl:pointer-fine:min-h-10"
                    >{{ $page }}</span>
                @elseif ($inLivewire)
                    <x-ui.button
                        variant="secondary"
                        wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                        wire:loading.attr="disabled"
                        wire:target="gotoPage,previousPage,nextPage"
                        aria-label="Halaman {{ $page }}"
                        class="px-3"
                    >{{ $page }}</x-ui.button>
                @else
                    <x-ui.button
                        variant="secondary"
                        :href="$paginator->url($page)"
                        aria-label="Halaman {{ $page }}"
                        class="px-3"
                    >{{ $page }}</x-ui.button>
                @endif
            @endforeach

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
