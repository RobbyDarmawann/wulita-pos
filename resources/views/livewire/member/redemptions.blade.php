<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Penukaran Poin"
        description="Pilih produk hadiah dan buat voucher untuk ditunjukkan ke kasir di toko."
    />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-center">
        <div class="lg:col-span-7">
            @include('partials.member-redemption-tabs', [
                'activeTab' => 'catalog',
                'waitingCount' => $waitingCount,
            ])
        </div>

        <x-ui.card class="flex items-center justify-between gap-3 lg:col-span-5">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
                    Saldo Poin Anda
                </p>
                <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                    {{ $member->points_balance }} poin
                </p>
            </div>
            <x-ui.badge :value="$member->level" class="shrink-0" />
        </x-ui.card>
    </div>

    @if ($errorBanner)
        <x-ui.alert variant="danger">{{ $errorBanner }}</x-ui.alert>
    @endif

    <p wire:loading.delay wire:target="previousPage,nextPage" class="text-sm text-wulita-text-secondary">
        Memuat data…
    </p>

    @if ($products->isEmpty())
        <x-ui.empty-state icon="gift">
            Belum ada produk penukaran poin yang aktif saat ini.
            <x-slot:action>
                <x-ui.button variant="primary" :href="route('member.katalog')">
                    Lihat Katalog Produk
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3">
            @foreach ($products as $product)
                @php
                    $levelMet = $member->level->meets($product->min_level);
                    $hasVariants = $product->variants->isNotEmpty();
                    $totalStock = $product->totalStock();
                    $pointPrice = (int) $product->point_price;
                    $canRedeem = $levelMet && $totalStock > 0 && $member->points_balance >= $pointPrice;
                    $variantOptions = $hasVariants
                        ? $product->variants
                            ->mapWithKeys(fn ($v) => [$v->id => "{$v->name} (Stok {$v->stock})"])
                            ->all()
                        : [];
                @endphp
                <x-ui.card class="flex h-full flex-col justify-between gap-3">
                    <div class="flex items-start gap-3">
                        @include('partials.image-thumb', [
                            'src' => $product->thumbnailUrl(),
                            'alt' => $product->name,
                            'size' => 'md',
                        ])
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="whitespace-nowrap text-base font-semibold text-wulita-dark">
                                    {{ $pointPrice }} poin
                                </span>
                                <x-ui.badge :value="$product->min_level" />
                            </div>
                            <h2 class="break-words text-sm font-semibold text-wulita-dark">
                                {{ $product->name }}
                            </h2>
                            <p class="text-xs text-wulita-text-secondary">
                                Syarat minimum level {{ $product->min_level->label() }} ·
                                {{ $totalStock > 0 ? "Stok {$totalStock}" : 'Stok habis' }}
                            </p>
                        </div>
                    </div>

                    @if (! $levelMet)
                        <div
                            class="flex items-center gap-2 rounded-lg border border-wulita-border
                                bg-wulita-surface-warm px-3 py-2 text-xs font-medium text-wulita-text-secondary"
                        >
                            <x-ui.icons.lock-closed class="size-4 shrink-0" />
                            <span>Terkunci · Syarat minimal Level {{ $product->min_level->label() }}</span>
                        </div>
                    @elseif ($hasVariants && $totalStock > 0)
                        <x-ui.select
                            label="Pilih Varian"
                            :name="'selectedVariants.' . $product->id"
                            :id="'variant-' . $product->id"
                            placeholder="Pilih varian produk…"
                            :options="$variantOptions"
                            wire:model="selectedVariants.{{ $product->id }}"
                        />
                    @endif

                    <x-ui.button
                        variant="secondary"
                        size="lg"
                        class="w-full"
                        :disabled="! $canRedeem"
                        wire:click="createVoucher({{ $product->id }})"
                        target="createVoucher({{ $product->id }})"
                    >
                        @if (! $levelMet)
                            Terkunci (Level {{ $product->min_level->label() }})
                        @elseif ($totalStock <= 0)
                            Stok Habis
                        @elseif ($member->points_balance < $pointPrice)
                            Poin Belum Cukup
                        @else
                            Tukar
                        @endif
                    </x-ui.button>
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$products" />
    @endif
</div>
