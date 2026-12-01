<section aria-labelledby="judul-keranjang" class="flex min-h-0 flex-1 flex-col gap-1 px-2 py-1 md:px-3">
    <div class="flex shrink-0 items-center justify-between gap-2">
        <h2 id="judul-keranjang" class="text-sm font-semibold text-wulita-dark">Keranjang Belanja</h2>
        <span class="text-xs text-wulita-text-secondary">{{ count($lines) }} item</span>
    </div>

    @if ($notice)
        <x-ui.alert variant="warning">{{ $notice }}</x-ui.alert>
    @endif

    <div class="min-h-0 flex-1 overflow-y-auto pr-1">
        @if ($lines === [])
            <div class="flex h-full flex-col items-center justify-center gap-2 py-3 text-center">
                <img
                    src="{{ asset('images/elemen/struk-belanja.svg') }}"
                    width="160"
                    height="160"
                    alt=""
                    decoding="async"
                    class="aspect-square w-14"
                >
                <p class="text-xs text-wulita-text-secondary">
                    Keranjang masih kosong. Klik produk di sebelah kiri untuk menambahkan.
                </p>
            </div>
        @else
            <ul class="flex flex-col gap-1 pb-1">
                @foreach ($lines as $line)
                    {{-- shrink-0 & baris rapat agar minimal 4 item + Subtotal utuh tanpa scroll di 1280x720. --}}
                    <li
                        wire:key="cart-{{ $line['key'] }}"
                        class="flex shrink-0 flex-wrap items-center justify-between gap-x-2 gap-y-1 rounded-lg
                            border border-wulita-border bg-wulita-surface px-2 py-1"
                    >
                        <div class="min-w-32 flex-1">
                            <p class="truncate text-sm font-semibold text-wulita-dark">
                                {{ $line['product']->name }}
                            </p>
                            <p class="truncate text-xs text-wulita-text-secondary">
                                @if ($line['variant'])
                                    {{ $line['variant']->name }} ·
                                @endif
                                <x-ui.money :amount="$line['price']" /> / pcs
                            </p>
                        </div>

                        <div class="ml-auto flex shrink-0 items-center gap-1">
                            <x-ui.button
                                variant="secondary"
                                size="icon"
                                wire:click="decrementItem('{{ $line['key'] }}')"
                                wire:loading.attr="disabled"
                                wire:target="decrementItem"
                                aria-label="Kurangi jumlah {{ $line['product']->name }}"
                            >
                                <x-ui.icons.minus class="size-4.5" />
                            </x-ui.button>
                            <span class="min-w-6 text-center text-sm font-semibold text-wulita-dark">
                                {{ $line['qty'] }}
                            </span>
                            <x-ui.button
                                variant="secondary"
                                size="icon"
                                wire:click="incrementItem('{{ $line['key'] }}')"
                                wire:loading.attr="disabled"
                                wire:target="incrementItem"
                                aria-label="Tambah jumlah {{ $line['product']->name }}"
                            >
                                <x-ui.icons.plus class="size-4.5" />
                            </x-ui.button>
                            <span
                                class="min-w-16 text-right text-sm font-semibold text-wulita-primary-active
                                    whitespace-nowrap"
                            >
                                <x-ui.money :amount="$line['subtotal']" />
                            </span>
                            <x-ui.button
                                variant="ghost"
                                size="icon"
                                wire:click="removeItem('{{ $line['key'] }}')"
                                wire:loading.attr="disabled"
                                wire:target="removeItem"
                                aria-label="Hapus {{ $line['product']->name }}"
                            >
                                <x-ui.icons.trash class="size-5 text-wulita-danger" />
                            </x-ui.button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div
        class="flex shrink-0 items-center justify-between border-t border-wulita-border pt-1
            text-xs text-wulita-text-secondary"
    >
        <span>Subtotal Keranjang</span>
        <span class="whitespace-nowrap text-sm font-semibold text-wulita-dark">
            <x-ui.money :amount="$subtotal" />
        </span>
    </div>
</section>
