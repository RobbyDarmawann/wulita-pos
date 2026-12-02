<section aria-labelledby="judul-member-kasir" class="shrink-0 border-b border-wulita-border px-2 py-1 md:px-3">
    <h2 id="judul-member-kasir" class="sr-only">Member (Opsional)</h2>

    @if ($selectedMember && ! $changingMember)
        {{-- Satu baris ringkas (51px) agar area keranjang muat >= 8 baris pada 1280x720 (Prompt 11I). --}}
        <div
            class="flex items-center justify-between gap-2 rounded-lg
                border border-wulita-border bg-wulita-surface px-2 py-1"
        >
            <div class="flex min-w-0 flex-1 items-center gap-1">
                <span
                    class="truncate text-xs font-semibold text-wulita-dark"
                    title="{{ $selectedMember->name }} ({{ $selectedMember->phone }})"
                >
                    {{ $selectedMember->name }}
                </span>
                <x-ui.badge :value="$selectedMember->level" />
                <span class="shrink-0 whitespace-nowrap text-xs text-wulita-text-secondary">
                    · {{ $selectedMember->points_balance }} poin
                </span>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                <x-ui.button variant="ghost" size="xs" wire:click="startChangeMember" target="startChangeMember">
                    Ganti
                </x-ui.button>
                <x-ui.button variant="ghost" size="xs" wire:click="detachMember" target="detachMember">
                    Lepas Member
                </x-ui.button>
            </div>
        </div>
    @else
        <form wire:submit="searchByPhone" class="flex items-start gap-2">
            <div class="min-w-0 flex-1">
                <x-ui.input
                    dense
                    label="Nomor HP Member (Opsional)"
                    name="phoneInput"
                    type="tel"
                    inputmode="numeric"
                    wire:model="phoneInput"
                    maxlength="20"
                    placeholder="Ketik no. HP lalu tekan Cari"
                />
            </div>
            <div class="flex shrink-0 items-center gap-1 pt-5">
                <x-ui.button type="submit" variant="secondary" size="xs" target="searchByPhone">Cari</x-ui.button>
                @if ($selectedMember && $changingMember)
                    <x-ui.button variant="ghost" size="xs" wire:click="cancelChangeMember" target="cancelChangeMember">
                        Batal
                    </x-ui.button>
                @endif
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

        <div class="mt-1">
            @include('partials.qr-scanner-box', [
                'buttonLabel' => 'Scan QR Member',
                'actionName' => 'attachByQrCode',
                'manualInputId' => 'phoneInput',
                'readerId' => 'qr-reader-member',
                'buttonSize' => 'xs',
                'secondaryAction' => 'openRegisterModal',
                'secondaryLabel' => 'Daftarkan Member Baru',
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
