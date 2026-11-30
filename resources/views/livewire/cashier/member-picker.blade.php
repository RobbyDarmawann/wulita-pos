<section aria-labelledby="judul-member-kasir" class="shrink-0 border-b border-wulita-border px-3 py-2">
    <div class="flex items-center justify-between gap-2">
        <h2 id="judul-member-kasir" class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
            Member (Opsional)
        </h2>
        @if (! $selectedMember)
            <x-ui.button
                variant="ghost"
                wire:click="openRegisterModal"
                target="openRegisterModal"
            >
                Daftarkan Member Baru
            </x-ui.button>
        @endif
    </div>

    @if ($selectedMember)
        <div
            class="mt-1 flex items-center justify-between gap-2 rounded-lg
                border border-wulita-border bg-wulita-surface px-3 py-2"
        >
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="truncate text-sm font-semibold text-wulita-dark">
                        {{ $selectedMember->name }}
                    </span>
                    <x-ui.badge :value="$selectedMember->level" />
                </div>
                <p class="text-xs text-wulita-text-secondary">
                    {{ $selectedMember->phone }} · {{ $selectedMember->points_balance }} poin
                </p>
            </div>
            <x-ui.button variant="ghost" wire:click="detachMember" target="detachMember">
                Lepas Member
            </x-ui.button>
        </div>
    @else
        <form wire:submit="searchByPhone" class="mt-1 flex items-start gap-2">
            <div class="min-w-0 flex-1">
                <x-ui.input
                    label="Nomor HP Member"
                    name="phoneInput"
                    type="tel"
                    inputmode="numeric"
                    wire:model="phoneInput"
                    maxlength="20"
                    placeholder="Ketik no. HP lalu tekan Cari"
                />
            </div>
            <div class="pt-6">
                <x-ui.button type="submit" variant="secondary" target="searchByPhone">Cari</x-ui.button>
            </div>
        </form>

        @if ($notFoundPhone)
            <p class="mt-1 text-xs text-wulita-primary-active">
                Nomor {{ $notFoundPhone }} belum terdaftar sebagai member.
            </p>
        @endif

        @if ($errors->has('memberCode'))
            <p class="mt-1 text-xs text-wulita-danger" role="alert">
                {{ $errors->first('memberCode') }}
            </p>
        @endif

        <div class="mt-2">
            @include('partials.qr-scanner-box', [
                'buttonLabel' => 'Scan QR Member',
                'actionName' => 'attachByQrCode',
                'manualInputId' => 'phoneInput',
                'readerId' => 'qr-reader-member',
            ])
        </div>
    @endif

    <x-ui.confirm-modal
        name="daftar-member-kasir"
        title="Daftarkan Member Baru"
        confirm-label="Simpan"
        cancel-label="Tutup"
        wire:ignore.self
    >
        <livewire:staff.register-member :compact="true" />
        <x-slot:confirm></x-slot:confirm>
    </x-ui.confirm-modal>
</section>
