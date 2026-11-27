<div>
    <x-ui.page-header :title="$productId ? 'Ubah Produk' : 'Tambah Produk'">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('pemilik.produk')">Kembali ke Daftar</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('success'))
        <x-ui.alert variant="success">{{ session('success') }}</x-ui.alert>
    @endif

    <x-ui.card>
        <form wire:submit="save" class="flex flex-col gap-4">
            <h2 class="text-base font-semibold text-wulita-dark">Informasi Produk</h2>

            <x-ui.select
                label="Kategori"
                name="form.category_id"
                :options="$categories"
                placeholder="Pilih kategori…"
                wire:model="form.category_id"
            />

            <x-ui.input label="Nama Produk" name="form.name" wire:model="form.name" :value="$form->name" />

            <div class="flex flex-col gap-1">
                <label for="form-description" class="text-sm font-medium text-wulita-dark">Deskripsi</label>
                <textarea
                    id="form-description"
                    wire:model="form.description"
                    rows="3"
                    class="w-full rounded-lg border border-wulita-text-secondary bg-wulita-surface px-3 py-2 text-sm text-wulita-dark placeholder:text-wulita-text-secondary"
                    placeholder="Deskripsi produk (opsional)"
                ></textarea>
                @error('form.description')
                    <p class="text-sm text-wulita-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-ui.input label="Harga (Rp)" name="form.price" type="number"
                    wire:model="form.price" :value="$form->price" />
                <x-ui.input label="Harga Promo (Rp)" name="form.discount_price" type="number"
                    wire:model="form.discount_price" :value="$form->discount_price"
                    help="Kosongkan bila tidak ada promo." />
            </div>

            @unless ($hasVariants)
                <x-ui.input label="Stok" name="form.stock" type="number"
                    wire:model="form.stock" :value="$form->stock" />
            @else
                <x-ui.alert variant="info">
                    Stok dikelola per varian. Total stok produk = jumlah stok semua varian.
                </x-ui.alert>
            @endunless

            <div class="flex flex-col gap-1">
                <label for="form-image-upload" class="text-sm font-medium text-wulita-dark">Foto Produk</label>
                @if ($product?->image && ! $form->image)
                    <div class="flex items-center gap-3">
                        @include('partials.image-thumb', [
                            'src' => $product->thumbnailUrl(),
                            'alt' => $product->name,
                            'size' => 'md',
                        ])
                        <span class="text-xs text-wulita-text-secondary">Foto saat ini</span>
                    </div>
                @endif
                <input
                    id="form-image-upload"
                    type="file"
                    wire:model="form.image"
                    accept=".jpg,.jpeg,.png,.webp"
                    class="text-sm text-wulita-dark file:mr-3 file:rounded-lg file:border-0 file:bg-wulita-primary-soft file:px-3 file:py-2 file:text-sm file:font-medium file:text-wulita-primary-active"
                >
                @error('form.image')
                    <p class="text-sm text-wulita-danger">{{ $message }}</p>
                @enderror
            </div>

            {{-- Bagian Penukaran Poin --}}
            <div class="border-t border-wulita-border pt-4">
                <h2 class="mb-3 text-base font-semibold text-wulita-dark">Penukaran Poin</h2>
                <div class="flex items-center gap-3">
                    <input
                        id="form-redeemable"
                        type="checkbox"
                        wire:model.live="form.is_redeemable"
                        class="h-5 w-5 rounded-lg border-wulita-text-secondary text-wulita-primary"
                    >
                    <label for="form-redeemable" class="text-sm text-wulita-dark">
                        Produk ini bisa ditukar dengan poin
                    </label>
                </div>

                @if ($form->is_redeemable)
                    <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-ui.input label="Harga Poin" name="form.point_price" type="number"
                            wire:model="form.point_price" :value="$form->point_price"
                            help="Jumlah poin yang dibutuhkan untuk menukar produk ini." />
                        <x-ui.select
                            label="Level Minimum"
                            name="form.min_level"
                            :options="['bronze' => 'Bronze', 'silver' => 'Silver', 'gold' => 'Gold']"
                            wire:model="form.min_level"
                        />
                    </div>
                @endif
            </div>

            <div class="flex gap-3">
                <x-ui.button type="submit" target="save">Simpan Produk</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    @if ($productId)
        <livewire:management.products.variants :product-id="$productId" />
    @endif
</div>
