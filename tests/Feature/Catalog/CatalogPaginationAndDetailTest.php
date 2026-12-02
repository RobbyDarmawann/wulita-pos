<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Enums\Level;
use App\Livewire\Management\Products\Index as OwnerProductsIndex;
use App\Livewire\Management\Products\Variants;
use App\Livewire\Member\Catalog as MemberCatalog;
use App\Livewire\Member\ProductDetail as MemberProductDetail;
use App\Livewire\PublicCatalog;
use App\Livewire\PublicProductDetail;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\PaginationNumbers;
use App\Support\ThumbnailPath;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Support\DemoProductPhotoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesImages;
use Tests\TestCase;

class CatalogPaginationAndDetailTest extends TestCase
{
    use MakesImages;
    use RefreshDatabase;

    public function test_both_catalogs_paginate_ten_per_page_with_active_numbers_and_prev_next(): void
    {
        $category = Category::factory()->create(['name' => 'Anyaman']);
        for ($i = 1; $i <= 12; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Product::factory()->create([
                'category_id' => $category->id,
                'name' => "Kerajinan Demo {$num}",
                'stock' => 6,
            ]);
        }

        Livewire::test(PublicCatalog::class)
            ->assertSee('Menampilkan 1–10 dari 12 data')
            ->assertSee('Kerajinan Demo 01')
            ->assertSee('Kerajinan Demo 10')
            ->assertDontSee('Kerajinan Demo 11')
            ->assertSeeHtml('aria-current="page"')
            ->assertSeeHtml("gotoPage(2, 'page')")
            ->call('gotoPage', 2, 'page')
            ->assertSee('Menampilkan 11–12 dari 12 data')
            ->assertSee('Kerajinan Demo 11')
            ->assertSee('Kerajinan Demo 12')
            ->assertDontSee('Kerajinan Demo 01')
            ->call('previousPage', 'page')
            ->assertSee('Kerajinan Demo 01')
            ->call('nextPage', 'page')
            ->assertSee('Kerajinan Demo 12');

        $member = Member::factory()->create();
        Livewire::actingAs($member, 'member')
            ->test(MemberCatalog::class)
            ->assertSee('Menampilkan 1–10 dari 12 data')
            ->assertSeeHtml('aria-current="page"')
            ->assertSeeHtml("gotoPage(2, 'page')")
            ->call('gotoPage', 2, 'page')
            ->assertSee('Kerajinan Demo 11')
            ->assertSee('Kerajinan Demo 12')
            ->call('previousPage', 'page')
            ->assertSee('Kerajinan Demo 01');

        // Verifikasi ringkasan elipsis saat jumlah halaman > 7 serta layar non-katalog tetap tanpa nomor halaman.
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], PaginationNumbers::for(3, 7));
        $this->assertSame([1, 2, 3, 4, 5, '...', 12], PaginationNumbers::for(2, 12));
        $this->assertSame([1, '...', 5, 6, 7, '...', 12], PaginationNumbers::for(6, 12));
        $this->assertSame([1, '...', 8, 9, 10, 11, 12], PaginationNumbers::for(10, 12));

        $owner = User::factory()->pemilik()->create();
        Product::factory()->count(8)->create(['category_id' => $category->id]);
        Livewire::actingAs($owner, 'web')
            ->test(OwnerProductsIndex::class)
            ->assertSee('Berikutnya')
            ->assertDontSeeHtml('gotoPage(')
            ->assertDontSeeHtml('aria-current="page"');
    }

    public function test_guest_and_member_product_detail_render_full_info_enforce_access_and_404(): void
    {
        $category = Category::factory()->create(['name' => 'Rajut & Karawo']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Pouch Rajut Motif Pinang',
            'slug' => 'pouch-rajut-pinang-uji',
            'description' => 'Pouch rajut tangan bermotif pinang dengan ritsleting halus dan lapisan dalam.',
            'price' => 60000,
            'discount_price' => 50000,
            'stock' => 18,
            'is_redeemable' => true,
            'point_price' => 250,
            'min_level' => Level::Silver,
        ]);

        // Katalog tamu menaut ke /produk/{slug} dan halaman detail tamu tampil tanpa login.
        $this->get('/')
            ->assertOk()
            ->assertSee(route('produk.detail', $product->slug), false);

        $this->get('/produk/' . $product->slug)
            ->assertOk()
            ->assertSee('Pouch Rajut Motif Pinang')
            ->assertSee('Rajut & Karawo')
            ->assertSee('Pouch rajut tangan bermotif pinang dengan ritsleting halus dan lapisan dalam.')
            ->assertSee('Rp50.000')
            ->assertSee('Rp60.000')
            ->assertSee('Stok 18')
            ->assertSee('toko fisik Wulita Handmade')
            ->assertSee(route('login'), false)
            ->assertDontSee('Keranjang');

        $this->get('/produk/slug-tidak-ada')->assertNotFound();
        $this->get('/member/katalog/' . $product->slug)->assertRedirect('/login');

        // Pemilik dilarang membuka detail area member (DENIED).
        $owner = User::factory()->pemilik()->create();
        $this->actingAs($owner, 'web')->get('/member/katalog/' . $product->slug)->assertForbidden();
        auth()->guard('web')->logout();

        $member = Member::factory()->silver()->create();
        $this->actingAs($member, 'member')
            ->get('/member/katalog')
            ->assertOk()
            ->assertSee(route('member.katalog.detail', $product->slug), false);

        $this->actingAs($member, 'member')
            ->get('/member/katalog/' . $product->slug)
            ->assertOk()
            ->assertSee('Pouch Rajut Motif Pinang')
            ->assertSee('Penukaran Poin Member')
            ->assertSee('250 poin')
            ->assertSee(route('member.penukaran'), false);

        $this->actingAs($member, 'member')
            ->get('/member/katalog/slug-tidak-ada')
            ->assertNotFound();
    }

    public function test_detail_gallery_snap_markup_and_variant_selection_updates_price_stock_and_slide(): void
    {
        $category = Category::factory()->create(['name' => 'Anyaman']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Peci Upia Karanji Gorontalo',
            'slug' => 'peci-upia-uji',
            'price' => 85000,
            'discount_price' => null,
            'image' => 'products/peci-utama.jpg',
            'stock' => 0,
        ]);
        $variantM = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Ukuran M',
            'price' => null,
            'image' => null,
            'stock' => 12,
        ]);
        $variantXl = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Ukuran XL',
            'price' => 90000,
            'image' => 'variants/peci-xl.jpg',
            'stock' => 4,
        ]);

        // Keadaan awal: belum ada varian terpilih; tampil total stok (16) dan harga produk (Rp85.000).
        Livewire::test(PublicProductDetail::class, ['product' => $product])
            ->assertSet('selectedVariantId', null)
            ->assertSeeHtml('x-data="wulitaProductGallery($el)"')
            ->assertSeeHtml('snap-x snap-mandatory overflow-x-auto')
            ->assertSee('Stok 16')
            ->assertSee('Rp85.000')
            ->assertSee('Total semua varian')
            ->call('selectVariant', $variantXl->id)
            ->assertSet('selectedVariantId', $variantXl->id)
            ->assertSee('Rp90.000')
            ->assertSee('Stok 4')
            ->assertSee('Varian Ukuran XL')
            ->assertSeeHtml('"initialSlide":1')
            ->call('selectVariant', $variantM->id)
            ->assertSet('selectedVariantId', $variantM->id)
            ->assertSee('Rp85.000')
            ->assertSee('Stok 12')
            ->assertSee('Varian Ukuran M')
            ->assertSeeHtml('"initialSlide":0');

        $member = Member::factory()->create();
        Livewire::actingAs($member, 'member')
            ->test(MemberProductDetail::class, ['product' => $product])
            ->call('selectVariant', $variantXl->id)
            ->assertSee('Rp90.000')
            ->assertSee('Stok 4');
    }

    public function test_owner_can_save_replace_remove_variant_photo_and_list_shows_thumbnail(): void
    {
        Storage::fake('public');
        $owner = User::factory()->pemilik()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'stock' => 0]);

        // Simpan varian dengan foto valid -> file & thumbnail tersimpan, daftar menampilkan thumbnail.
        Livewire::actingAs($owner, 'web')
            ->test(Variants::class, ['productId' => $product->id])
            ->call('startCreate')
            ->set('form.name', 'Cokelat Tanah')
            ->set('form.stock', '8')
            ->set('form.image', $this->makeValidJpg())
            ->call('save')
            ->assertHasNoErrors();

        $withPhoto = ProductVariant::query()->where('name', 'Cokelat Tanah')->firstOrFail();
        $this->assertNotNull($withPhoto->image);
        Storage::disk('public')->assertExists($withPhoto->image);
        Storage::disk('public')->assertExists(ThumbnailPath::derive($withPhoto->image));

        Livewire::actingAs($owner, 'web')
            ->test(Variants::class, ['productId' => $product->id])
            ->assertSee($withPhoto->thumbnailUrl(), false);

        // Simpan varian tanpa foto -> kolom image null.
        Livewire::actingAs($owner, 'web')
            ->test(Variants::class, ['productId' => $product->id])
            ->call('startCreate')
            ->set('form.name', 'Natural Gading')
            ->set('form.stock', '10')
            ->call('save')
            ->assertHasNoErrors();

        $withoutPhoto = ProductVariant::query()->where('name', 'Natural Gading')->firstOrFail();
        $this->assertNull($withoutPhoto->image);

        // Hapus foto varian saat ubah -> kolom null & berkas lama dihapus dari storage.
        $oldImage = $withPhoto->image;
        Livewire::actingAs($owner, 'web')
            ->test(Variants::class, ['productId' => $product->id])
            ->call('edit', $withPhoto->id)
            ->call('markRemoveImage')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($withPhoto->fresh()->image);
        Storage::disk('public')->assertMissing($oldImage);

        // Berkas SVG ditolak validasi K11.
        Livewire::actingAs($owner, 'web')
            ->test(Variants::class, ['productId' => $product->id])
            ->call('startCreate')
            ->set('form.name', 'Varian SVG')
            ->set('form.stock', '3')
            ->set('form.image', $this->makeSvgFile())
            ->assertHasErrors('form.image');
    }

    public function test_demo_seeder_loads_full_descriptions_and_three_mapped_photos_idempotently(): void
    {
        Storage::fake('public');
        $this->app->detectEnvironment(fn () => 'local');

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])->assertExitCode(0);

        $this->assertSame(12, Product::query()->count());

        $tas = Product::query()->where('slug', 'tas-anyaman-pandan-karawo')->firstOrFail();
        $peci = Product::query()->where('slug', 'peci-upia-karanji-gorontalo')->firstOrFail();
        $selendang = Product::query()->where('slug', 'selendang-sulam-karawo-cengkeh')->firstOrFail();
        $bros = Product::query()->where('slug', 'bros-kayu-hitam-sulam-karawo')->firstOrFail();

        $this->assertStringContainsString('Ukuran kurang-lebih 32 × 12 × 26 cm.', (string) $tas->description);
        $this->assertStringContainsString('lingkar kepala kurang-lebih M 56 cm', (string) $peci->description);
        $this->assertStringContainsString('warisan budaya', (string) $selendang->description);
        $this->assertStringContainsString('peniti logam di bagian belakang', (string) $bros->description);

        $mappedSlugs = array_keys(DemoProductPhotoSeeder::PHOTO_MAP);
        foreach ($mappedSlugs as $slug) {
            $product = Product::query()->where('slug', $slug)->firstOrFail();
            $this->assertNotNull($product->image, "Foto demo harus terisi untuk {$slug}");
            Storage::disk('public')->assertExists($product->image);
            Storage::disk('public')->assertExists(ThumbnailPath::derive($product->image));
        }

        $unmappedWithImage = Product::query()
            ->whereNotIn('slug', $mappedSlugs)
            ->whereNotNull('image')
            ->count();
        $this->assertSame(0, $unmappedWithImage);
        $this->assertSame(0, ProductVariant::query()->whereNotNull('image')->count());
        $this->assertSame([], app(DemoProductPhotoSeeder::class)->seedAvailablePhotos(base_path('tidak-ada-11h')));
    }
}
