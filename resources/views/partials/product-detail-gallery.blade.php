<div class="flex flex-col gap-3">
    <div
        wire:ignore.self
        x-ref="track"
        x-on:scroll.debounce.100ms="syncFromScroll()"
        aria-label="Galeri foto produk"
        class="flex snap-x snap-mandatory overflow-x-auto rounded-xl border border-wulita-border bg-wulita-bg"
    >
        @foreach ($slides as $idx => $slide)
            <div data-slide-index="{{ $idx }}" class="w-full shrink-0 snap-center">
                @if ($slide['imageUrl'])
                    <img
                        src="{{ $slide['imageUrl'] }}"
                        alt="{{ $slide['alt'] }}"
                        width="800"
                        height="600"
                        loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
                        decoding="async"
                        class="aspect-4/3 w-full object-cover"
                    >
                @else
                    <div class="flex aspect-4/3 w-full items-center justify-center bg-wulita-bg">
                        <x-ui.icons.photo class="size-6 text-wulita-text-secondary" />
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    @if (count($slides) > 1)
        <div class="flex items-center justify-between gap-2">
            <x-ui.button
                variant="secondary"
                size="icon"
                x-on:click="stepSlide(-1)"
                x-bind:disabled="activeIndex <= 0"
                aria-label="Gambar sebelumnya"
            >
                <x-ui.icons.chevron-left class="size-5" />
            </x-ui.button>
            <p class="text-xs text-wulita-text-secondary">
                Slide <span x-text="activeIndex + 1">1</span> dari {{ count($slides) }}
            </p>
            <x-ui.button
                variant="secondary"
                size="icon"
                x-on:click="stepSlide(1)"
                x-bind:disabled="activeIndex >= slideCount - 1"
                aria-label="Gambar berikutnya"
            >
                <x-ui.icons.chevron-right class="size-5" />
            </x-ui.button>
        </div>

        <div class="flex gap-2 overflow-x-auto pb-1" aria-label="Thumbnail galeri produk">
            @foreach ($slides as $idx => $slide)
                <x-ui.button
                    variant="ghost"
                    x-on:click="goToSlide({{ $idx }})"
                    x-bind:aria-current="activeIndex === {{ $idx }} ? 'true' : 'false'"
                    x-bind:class="activeIndex === {{ $idx }}
                        ? 'border-2 border-wulita-primary bg-wulita-primary-soft'
                        : 'border border-wulita-border bg-wulita-surface'"
                    aria-label="Lihat foto {{ $slide['label'] }}"
                    class="h-auto shrink-0 p-1"
                >
                    @include('partials.image-thumb', [
                        'src' => $slide['thumbUrl'],
                        'alt' => $slide['label'],
                        'size' => 'sm',
                    ])
                </x-ui.button>
            @endforeach
        </div>
    @endif
</div>
