<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Riwayat Poin"
        description="Catatan keluar-masuk poin beserta saldo berjalan dari mutasi terbaru."
    />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-center">
        <div class="lg:col-span-7">
            @include('partials.member-history-tabs', ['activeTab' => 'points'])
        </div>

        <x-ui.card class="flex items-center justify-between gap-3 lg:col-span-5">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
                    Saldo Poin Saat Ini
                </p>
                <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                    {{ $member->points_balance }} poin
                </p>
            </div>
            <x-ui.badge :value="$member->level" class="shrink-0" />
        </x-ui.card>
    </div>

    <p wire:loading.delay wire:target="previousPage,nextPage" class="text-sm text-wulita-text-secondary">
        Memuat data…
    </p>

    @if ($histories->isEmpty())
        <x-ui.empty-state icon="clock">
            Belum ada riwayat perubahan poin pada akun member Anda.
            <x-slot:action>
                <x-ui.button variant="primary" :href="route('member.katalog')">
                    Lihat Katalog Produk
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @foreach ($histories as $entry)
                <x-ui.card class="flex flex-col gap-2">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="break-words text-sm font-semibold text-wulita-dark">
                                {{ $entry->description }}
                            </h2>
                            <p class="text-xs text-wulita-text-secondary">
                                {{ $entry->created_at->translatedFormat('d F Y') }},
                                {{ $entry->created_at->format('H:i') }} WITA
                            </p>
                        </div>
                        <p
                            @class([
                                'shrink-0 whitespace-nowrap text-right text-base font-semibold',
                                'text-wulita-dark' => $entry->amount >= 0,
                                'text-wulita-danger' => $entry->amount < 0,
                            ])
                        >
                            {{ $entry->amount > 0 ? '+' . $entry->amount : $entry->amount }} poin
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-wulita-border pt-2 text-xs">
                        <span class="min-w-0 truncate text-wulita-text-secondary">
                            Rujukan: <strong class="font-medium text-wulita-dark">{{ $entry->referenceCode() }}</strong>
                        </span>
                        <span class="shrink-0 whitespace-nowrap text-wulita-text-secondary">
                            Saldo:
                            <strong class="font-semibold text-wulita-dark">
                                {{ $runningBalances[$entry->id] }} poin
                            </strong>
                        </span>
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$histories" />
    @endif
</div>
