<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Beranda Member"
        description="Ringkasan keanggotaan, poin, dan progres level Anda di Wulita Handmade."
    />

    @if (session('member_welcome'))
        <x-ui.alert variant="success">
            <span class="break-words">{{ session('member_welcome') }}</span>
        </x-ui.alert>
    @endif

    <x-ui.card class="flex flex-col gap-4">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="break-words text-base font-semibold text-wulita-dark">{{ $member->name }}</h2>
                <p class="text-xs text-wulita-text-secondary">
                    {{ $member->phone }} · Kode {{ $member->member_code }}
                </p>
            </div>
            <x-ui.badge :value="$member->level" class="shrink-0" />
        </div>

        <div class="flex flex-col gap-1 border-t border-wulita-border pt-4">
            <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
                Level Saat Ini
            </p>
            <p class="text-2xl font-semibold text-wulita-dark">Level {{ $member->level->label() }}</p>
            <p class="text-sm text-wulita-text-secondary">{{ $progressText }}</p>
        </div>

        <div class="flex flex-col gap-1 border-t border-wulita-border pt-4">
            <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
                Saldo Poin
            </p>
            <p class="text-2xl font-semibold text-wulita-dark">{{ $member->points_balance }} poin</p>
        </div>
    </x-ui.card>

    <x-ui.button variant="primary" size="lg" :href="route('member.katalog')" class="w-full">
        Lihat Katalog Produk
    </x-ui.button>
</div>
