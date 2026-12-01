<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Riwayat Transaksi"
        description="Daftar belanja Anda di toko Wulita Handmade beserta rincian itemnya."
    />

    <div class="lg:max-w-xl">
        @include('partials.member-history-tabs', ['activeTab' => 'transactions'])
    </div>

    @if ($errors->has('transactionId'))
        <x-ui.alert variant="danger">{{ $errors->first('transactionId') }}</x-ui.alert>
    @endif

    <p
        wire:loading.delay
        wire:target="previousPage,nextPage,toggleDetail"
        class="text-sm text-wulita-text-secondary"
    >
        Memuat data…
    </p>

    @if ($transactions->isEmpty())
        <x-ui.empty-state icon="document-text">
            Belum ada transaksi belanja yang tercatat pada akun member Anda.
            <x-slot:action>
                <x-ui.button variant="primary" :href="route('member.katalog')">
                    Lihat Katalog Produk
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:items-start">
            @foreach ($transactions as $transaction)
                @php
                    $isExpanded = $expandedTransactionId === $transaction->id
                        && $selectedTransaction !== null
                        && $selectedTransaction->id === $transaction->id;
                @endphp
                <x-ui.card class="flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-sm font-semibold text-wulita-dark">
                                {{ $transaction->code }}
                            </h2>
                            <p class="text-xs text-wulita-text-secondary">
                                {{ $transaction->created_at->translatedFormat('d F Y') }},
                                {{ $transaction->created_at->format('H:i') }} WITA
                            </p>
                            <p class="text-xs text-wulita-text-secondary">
                                {{ $transaction->payment_method->label() }} · {{ $transaction->items_count }} item
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="whitespace-nowrap text-base font-semibold text-wulita-dark">
                                <x-ui.money :amount="$transaction->total" />
                            </p>
                            <p class="whitespace-nowrap text-xs font-medium text-wulita-dark">
                                +{{ $transaction->points_earned }} poin
                            </p>
                        </div>
                    </div>

                    <x-ui.button
                        variant="secondary"
                        size="lg"
                        class="w-full"
                        wire:click="toggleDetail({{ $transaction->id }})"
                        target="toggleDetail({{ $transaction->id }})"
                        :aria-expanded="$isExpanded ? 'true' : 'false'"
                    >
                        {{ $isExpanded ? 'Tutup Rincian Item' : 'Lihat Rincian Item' }}
                    </x-ui.button>

                    @if ($isExpanded)
                        <div class="flex flex-col gap-3 border-t border-wulita-border pt-3">
                            <h3 class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
                                Rincian Item Belanja
                            </h3>

                            @foreach ($selectedTransaction->items as $item)
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="break-words text-sm font-medium text-wulita-dark">
                                            {{ $item->displayName() }}
                                        </p>
                                        <p class="text-xs text-wulita-text-secondary">
                                            <x-ui.money :amount="$item->price" /> × {{ $item->qty }}
                                        </p>
                                    </div>
                                    <p
                                        class="shrink-0 whitespace-nowrap text-right
                                            text-sm font-semibold text-wulita-dark"
                                    >
                                        <x-ui.money :amount="$item->subtotal" />
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$transactions" />
    @endif
</div>
