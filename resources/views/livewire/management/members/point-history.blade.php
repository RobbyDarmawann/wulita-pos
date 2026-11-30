<div class="flex flex-col gap-6">
    <x-ui.page-header
        :title="'Riwayat Poin — ' . $member->name"
        description="Catatan keluar-masuk poin member beserta rujukan transaksinya."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('pemilik.member')">
                Kembali
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="flex min-w-0 flex-col gap-1">
            <span class="text-sm text-wulita-text-secondary">Identitas & Level</span>
            <div class="flex flex-wrap items-center gap-2">
                <span class="break-words text-base font-semibold text-wulita-dark">{{ $member->phone }}</span>
                <x-ui.badge :value="$member->level" />
            </div>
            <span class="text-xs text-wulita-text-secondary">Kode {{ $member->member_code }}</span>
        </div>

        @foreach ([
            ['label' => 'Saldo Poin Saat Ini', 'value' => $member->points_balance . ' poin'],
            ['label' => 'Total Transaksi Lunas', 'value' => (string) $member->total_transactions],
        ] as $stat)
            <div
                class="flex flex-col gap-1 border-t border-wulita-border pt-4
                    md:border-t-0 md:border-l md:pt-0 md:pl-4"
            >
                <span class="text-sm text-wulita-text-secondary">{{ $stat['label'] }}</span>
                <span class="text-2xl font-semibold text-wulita-dark">{{ $stat['value'] }}</span>
            </div>
        @endforeach
    </x-ui.card>

    <p wire:loading.delay wire:target="previousPage,nextPage" class="text-sm text-wulita-text-secondary">
        Memuat data…
    </p>

    @if ($histories->isEmpty())
        <x-ui.empty-state>
            Belum ada riwayat perubahan poin untuk member "{{ $member->name }}".
            <x-slot:action>
                <x-ui.button variant="secondary" :href="route('pemilik.member')">
                    Kembali ke Daftar Member
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table :columns="[
            'Waktu',
            'Keterangan',
            ['label' => 'Perubahan (+/−)', 'align' => 'right'],
            'Rujukan',
        ]">
            @foreach ($histories as $entry)
                <tr class="hover:bg-wulita-primary-softer">
                    <td class="whitespace-nowrap px-4 py-3 text-wulita-text-secondary">
                        {{ $entry->created_at->translatedFormat('d F Y') }},
                        {{ $entry->created_at->format('H:i') }} WITA
                    </td>
                    <td class="px-4 py-3 text-wulita-dark">{{ $entry->description }}</td>
                    <td
                        @class([
                            'whitespace-nowrap px-4 py-3 text-right font-semibold',
                            'text-wulita-dark' => $entry->amount >= 0,
                            'text-wulita-danger' => $entry->amount < 0,
                        ])
                    >
                        {{ $entry->amount > 0 ? '+' . $entry->amount : $entry->amount }} poin
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-medium text-wulita-dark">
                        {{ $entry->referenceCode() }}
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.pagination :paginator="$histories" />
    @endif
</div>
