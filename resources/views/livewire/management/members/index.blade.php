<div class="flex flex-col gap-6">
    <x-ui.page-header title="Member" description="Daftar member, level, dan saldo poin pelanggan.">
        <x-slot:actions>
            @if (! $showRegisterForm)
                <x-ui.button wire:click="openRegisterForm" target="openRegisterForm">
                    Daftarkan Member
                </x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($successMessage)
        <x-ui.alert variant="success">{{ $successMessage }}</x-ui.alert>
    @endif

    @if ($errors->has('memberId'))
        <x-ui.alert variant="danger">{{ $errors->first('memberId') }}</x-ui.alert>
    @endif

    @if ($showRegisterForm)
        <livewire:staff.register-member />
    @endif

    <form wire:submit="applySearch" class="flex flex-col gap-3 md:flex-row md:items-end">
        <div class="min-w-0 flex-1">
            <x-ui.input
                label="Cari Member"
                name="searchInput"
                type="search"
                wire:model="searchInput"
                maxlength="100"
                placeholder="Nama, nomor HP, atau kode member…"
            />
        </div>
        <div class="flex gap-2">
            <x-ui.button type="submit" variant="secondary" target="applySearch">Cari</x-ui.button>
            @if ($appliedSearch !== '')
                <x-ui.button variant="ghost" wire:click="resetSearch" target="resetSearch">
                    Reset
                </x-ui.button>
            @endif
        </div>
    </form>

    <p
        wire:loading.delay
        wire:target="applySearch,resetSearch,previousPage,nextPage,showMemberQr"
        class="text-sm text-wulita-text-secondary"
    >Memuat data…</p>

    @if ($members->isEmpty())
        <x-ui.empty-state>
            @if ($appliedSearch !== '')
                Tidak ada member yang cocok dengan pencarian "{{ $appliedSearch }}".
                <x-slot:action>
                    <x-ui.button variant="secondary" wire:click="resetSearch" target="resetSearch">
                        Tampilkan Semua Member
                    </x-ui.button>
                </x-slot:action>
            @else
                Belum ada member terdaftar. Daftarkan member pertama saat pelanggan berkunjung ke toko.
                @if (! $showRegisterForm)
                    <x-slot:action>
                        <x-ui.button variant="secondary" wire:click="openRegisterForm" target="openRegisterForm">
                            Daftarkan Member Pertama
                        </x-ui.button>
                    </x-slot:action>
                @endif
            @endif
        </x-ui.empty-state>
    @else
        <x-ui.table :columns="[
            'Nama',
            'Nomor HP',
            'Level',
            ['label' => 'Saldo Poin', 'align' => 'right'],
            ['label' => 'Total Transaksi', 'align' => 'right'],
            'Aksi',
        ]">
            @foreach ($members as $member)
                <tr class="hover:bg-wulita-primary-softer">
                    <td class="px-4 py-3">
                        <div class="flex min-w-0 flex-col">
                            <a
                                href="{{ route('pemilik.member.poin', $member) }}"
                                class="break-words font-medium text-wulita-primary-hover underline
                                    decoration-wulita-border-strong underline-offset-4
                                    hover:text-wulita-primary-active"
                            >{{ $member->name }}</a>
                            <span class="text-xs text-wulita-text-secondary">{{ $member->member_code }}</span>
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-wulita-dark">{{ $member->phone }}</td>
                    <td class="px-4 py-3">
                        <x-ui.badge :value="$member->level" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-wulita-dark">
                        {{ $member->points_balance }} poin
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-wulita-text-secondary">
                        {{ $member->total_transactions }}
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button
                                variant="secondary"
                                wire:click="showMemberQr({{ $member->id }})"
                                target="showMemberQr({{ $member->id }})"
                            >
                                <x-ui.icons.qr-code class="size-4.5 shrink-0" />
                                <span>Lihat QR</span>
                            </x-ui.button>
                            <x-ui.button variant="ghost" :href="route('pemilik.member.poin', $member)">
                                Riwayat Poin
                            </x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.pagination :paginator="$members" />
    @endif

    <x-ui.confirm-modal
        name="qr-member-pemilik"
        title="QR Identitas Member"
        confirm-label="Tutup"
        cancel-label="Tutup"
    >
        @if ($selectedQr)
            <div class="flex flex-col gap-3">
                <p class="break-words text-sm text-wulita-dark">
                    Member: <strong class="font-semibold">{{ $selectedQr['member']->name }}</strong>
                </p>
                @include('partials.member-qr-card', [
                    'memberCode' => $selectedQr['member']->member_code,
                    'qrSvg' => $selectedQr['qrSvg'],
                    'caption' => 'Isi QR hanya memuat kode unik member di atas (tanpa nomor HP atau data pribadi).',
                ])
            </div>
        @endif
        <x-slot:confirm></x-slot:confirm>
    </x-ui.confirm-modal>
</div>
