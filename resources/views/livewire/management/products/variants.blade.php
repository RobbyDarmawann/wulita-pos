<div>
    <x-ui.card>
        <div class="flex flex-col gap-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-wulita-dark">Varian Produk</h2>
                @if (! $editing)
                    <x-ui.button size="md" wire:click="startCreate" target="startCreate">
                        Tambah Varian
                    </x-ui.button>
                @endif
            </div>

            @if ($editing)
                <form wire:submit="save" class="flex flex-col gap-3 rounded-lg border border-wulita-border p-4">
                    <x-ui.input label="Nama Varian" name="form.name" wire:model="form.name"
                        :value="$form->name" />
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <x-ui.input label="Harga Khusus (Rp)" name="form.price" type="number"
                            wire:model="form.price" :value="$form->price"
                            help="Kosongkan untuk ikut harga produk." />
                        <x-ui.input label="Stok" name="form.stock" type="number"
                            wire:model="form.stock" :value="$form->stock" />
                    </div>
                    <x-ui.input
                        label="Foto Varian (Opsional)"
                        name="form.image"
                        id="variant-image-upload"
                        type="file"
                        wire:model="form.image"
                        accept=".jpg,.jpeg,.png,.webp"
                        help="Kosongkan untuk memakai foto produk utama."
                    >
                        @if ($existingImageUrl && ! $form->image)
                            <x-slot:before>
                                <div class="flex flex-wrap items-center gap-3 pb-1">
                                    @include('partials.image-thumb', [
                                        'src' => $existingImageUrl,
                                        'alt' => $form->name ?: 'Foto varian',
                                        'size' => 'sm',
                                    ])
                                    <span class="text-xs text-wulita-text-secondary">Foto varian saat ini</span>
                                    <x-ui.button
                                        variant="ghost"
                                        size="md"
                                        wire:click="markRemoveImage"
                                        target="markRemoveImage"
                                    >
                                        Hapus Foto
                                    </x-ui.button>
                                </div>
                            </x-slot:before>
                        @endif
                    </x-ui.input>
                    <div class="flex gap-3">
                        <x-ui.button type="submit" target="save">Simpan Varian</x-ui.button>
                        <x-ui.button variant="ghost" wire:click="cancelEdit" target="cancelEdit">Batal</x-ui.button>
                    </div>
                </form>
            @endif

            @if ($variants->isEmpty())
                <p class="text-sm text-wulita-text-secondary">
                    Belum ada varian. Tambahkan varian bila produk ini memiliki pilihan (ukuran, warna, dsb.).
                </p>
            @else
                <x-ui.table :columns="[
                    'Nama Varian',
                    ['label' => 'Harga', 'align' => 'right'],
                    ['label' => 'Stok', 'align' => 'right'],
                    'Aksi',
                ]">
                    @foreach ($variants as $variant)
                        <tr class="hover:bg-wulita-primary-softer">
                            <td class="px-4 py-3 font-medium text-wulita-dark">
                                <div class="flex items-center gap-3">
                                    @include('partials.image-thumb', [
                                        'src' => $variant->thumbnailUrl(),
                                        'alt' => $variant->name,
                                        'size' => 'sm',
                                    ])
                                    <span>{{ $variant->name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($variant->price !== null)
                                    <x-ui.money :amount="$variant->price" />
                                @else
                                    <span class="text-wulita-text-secondary">Ikut produk</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span @class([
                                    'text-wulita-danger font-semibold' => $variant->stock <= 5 && $variant->stock > 0,
                                    'text-wulita-danger' => $variant->stock === 0,
                                ])>
                                    {{ $variant->stock }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <x-ui.button variant="ghost" size="md"
                                        wire:click="edit({{ $variant->id }})" target="edit">
                                        Ubah
                                    </x-ui.button>
                                    <x-ui.button variant="ghost" size="md"
                                        wire:click="confirmDelete({{ $variant->id }})" target="confirmDelete">
                                        Hapus
                                    </x-ui.button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </div>
    </x-ui.card>

    <x-ui.confirm-modal
        name="delete-variant"
        title="Hapus Varian"
        confirm-label="Hapus"
        confirm-action="delete"
        wire:ignore.self
    >
        Yakin ingin menghapus varian ini? Stok varian akan hilang.
    </x-ui.confirm-modal>
</div>
