@props([
    'member',
    'products',
])

<x-ui.card class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-wulita-border pb-3">
        <div class="flex items-center gap-3">
            <div>
                <h2 class="text-base font-semibold text-wulita-dark">{{ $member->name }}</h2>
                <p class="text-xs text-wulita-text-secondary">
                    {{ $member->phone }} · Saldo {{ $member->points_balance }} poin
                </p>
            </div>
            <x-ui.badge :value="$member->level" />
        </div>
        <x-ui.button variant="ghost" wire:click="clearSelectedMember" target="clearSelectedMember">
            Ganti Member
        </x-ui.button>
    </div>

    @if ($products->isEmpty())
        <x-ui.empty-state icon="gift">
            Belum ada produk penukaran yang memenuhi saldo poin, syarat level, dan stok untuk member ini.
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($products as $product)
                @php
                    $variantOpts = $product->variants->isNotEmpty()
                        ? $product->variants
                            ->filter(fn ($v) => $v->stock > 0)
                            ->mapWithKeys(fn ($v) => [$v->id => "{$v->name} (Stok {$v->stock})"])
                            ->all()
                        : [];
                @endphp
                <div class="flex flex-col gap-3 rounded-xl border border-wulita-border p-4">
                    <div class="flex items-start gap-3">
                        @include('partials.image-thumb', [
                            'src' => $product->thumbnailUrl(),
                            'alt' => $product->name,
                            'size' => 'sm',
                        ])
                        <div class="min-w-0 flex-1">
                            <p class="break-words text-sm font-semibold text-wulita-dark">
                                {{ $product->name }}
                            </p>
                            <p class="text-xs text-wulita-text-secondary">
                                {{ $product->point_price }} poin · Stok {{ $product->totalStock() }}
                            </p>
                        </div>
                    </div>

                    @if ($variantOpts !== [])
                        <x-ui.select
                            label="Varian"
                            :name="'selectedVariants.' . $product->id"
                            :id="'cashier-variant-' . $product->id"
                            placeholder="Pilih varian…"
                            :options="$variantOpts"
                            wire:model="selectedVariants.{{ $product->id }}"
                        />
                    @endif

                    <x-ui.button
                        variant="secondary"
                        size="lg"
                        class="mt-auto w-full"
                        wire:click="initiateDirectRedemption({{ $product->id }})"
                        target="initiateDirectRedemption({{ $product->id }})"
                    >
                        Pilih Produk
                    </x-ui.button>
                </div>
            @endforeach
        </div>
    @endif
</x-ui.card>
