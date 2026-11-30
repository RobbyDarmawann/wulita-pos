<div>
    <x-ui.page-header title="Kategori" description="Kelola kategori produk.">
        <x-slot:actions>
            @if (! $this->editing)
                <x-ui.button wire:click="$set('editing', true)" target="$set">Tambah Kategori</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errorMessage)
        <x-ui.alert variant="danger">{{ $errorMessage }}</x-ui.alert>
    @endif

    @if ($editing)
        <x-ui.card>
            <form wire:submit="save" class="flex flex-col gap-4">
                <h2 class="text-base font-semibold text-wulita-dark">
                    {{ $form->categoryId ? 'Ubah Kategori' : 'Tambah Kategori' }}
                </h2>
                <x-ui.input
                    label="Nama Kategori"
                    name="form.name"
                    wire:model="form.name"
                    :value="$form->name"
                />
                <div class="flex flex-col gap-1">
                    <label for="form-image" class="text-sm font-medium text-wulita-dark">Foto Kategori</label>
                    <input
                        id="form-image"
                        type="file"
                        wire:model="form.image"
                        accept=".jpg,.jpeg,.png,.webp"
                        class="text-sm text-wulita-dark file:mr-3 file:rounded-lg file:border-0 file:bg-wulita-primary-soft file:px-3 file:py-2 file:text-sm file:font-medium file:text-wulita-primary-active"
                    >
                    @error('form.image')
                        <p class="text-sm text-wulita-danger">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex gap-3">
                    <x-ui.button type="submit" target="save">Simpan</x-ui.button>
                    <x-ui.button variant="ghost" wire:click="cancelEdit" target="cancelEdit">Batal</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @endif

    @if ($categories->isEmpty() && ! $editing)
        <x-ui.empty-state>
            Belum ada kategori. Tambahkan kategori pertama untuk mulai mengatur produk.
        </x-ui.empty-state>
    @elseif ($categories->isNotEmpty())
        <x-ui.table :columns="['Foto', 'Nama', ['label' => 'Jumlah Produk', 'align' => 'right'], 'Aksi']">
            @foreach ($categories as $category)
                <tr class="hover:bg-wulita-primary-softer">
                    <td class="px-4 py-3">
                        @include('partials.image-thumb', [
                            'src' => $category->imageUrl(),
                            'alt' => $category->name,
                            'size' => 'sm',
                        ])
                    </td>
                    <td class="px-4 py-3 font-medium text-wulita-dark">{{ $category->name }}</td>
                    <td class="px-4 py-3 text-right text-wulita-text-secondary">{{ $category->products_count }}</td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <x-ui.button variant="ghost" size="md" wire:click="edit({{ $category->id }})"
                                target="edit">
                                Ubah
                            </x-ui.button>
                            <x-ui.button variant="ghost" size="md"
                                wire:click="confirmDelete({{ $category->id }})" target="confirmDelete">
                                Hapus
                            </x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.pagination :paginator="$categories" />
    @endif

    <x-ui.confirm-modal
        name="delete-category"
        title="Hapus Kategori"
        confirm-label="Hapus"
        confirm-action="delete"
        wire:ignore.self
    >
        Yakin ingin menghapus kategori ini? Semua produk dalam kategori ini juga akan terhapus.
    </x-ui.confirm-modal>
</div>
