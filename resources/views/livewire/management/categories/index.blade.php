<div class="flex flex-col gap-6">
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
                <x-ui.input
                    label="Foto Kategori"
                    name="form.image"
                    id="form-image"
                    type="file"
                    wire:model="form.image"
                    accept=".jpg,.jpeg,.png,.webp"
                />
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
            <x-slot:action>
                <x-ui.button variant="secondary" wire:click="$set('editing', true)" target="$set">
                    Tambah Kategori Pertama
                </x-ui.button>
            </x-slot:action>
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
        confirm-label="Hapus Kategori"
        confirm-action="delete"
        wire:ignore.self
    >
        Yakin ingin menghapus kategori ini? Semua produk dalam kategori ini juga akan terhapus.
    </x-ui.confirm-modal>
</div>
