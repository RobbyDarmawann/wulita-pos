<?php

namespace Tests\Feature;

use App\Actions\Shift\OpenShift;
use App\Livewire\Cashier\MemberPicker;
use App\Livewire\Management\Products\Editor;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class CoastalSandVisualRefreshTest extends TestCase
{
    use RefreshDatabase;

    public function test_livewire_progress_bar_uses_wulita_primary_amber(): void
    {
        $this->assertSame('#B45309', config('livewire.navigate.progress_bar_color'));
    }

    public function test_coastal_sand_tokens_and_wcag_aa_contrast_ratios_pass(): void
    {
        $css = (string) file_get_contents(resource_path('css/tokens.css'));

        foreach (['#B45309', '#FAF6EC', '#FFFEFA', '#F2EBDC', '#FCF9F2', '#E6DEC9', '#D6C8B0'] as $hex) {
            $this->assertStringContainsString($hex, $css);
        }

        $pairs = [
            ['#2B231D', '#FAF6EC'], ['#2B231D', '#FFFEFA'], ['#2B231D', '#F2EBDC'], ['#2B231D', '#FCF9F2'],
            ['#2B231D', '#FEF4E2'], ['#2B231D', '#E8F3EB'], ['#635649', '#FAF6EC'], ['#635649', '#FFFEFA'],
            ['#635649', '#F2EBDC'], ['#635649', '#FCF9F2'], ['#635649', '#EDE7DC'], ['#B45309', '#FAF6EC'],
            ['#B45309', '#FFFEFA'], ['#B45309', '#FCF9F2'], ['#B45309', '#FEF4E2'], ['#92400E', '#F2EBDC'],
            ['#78350F', '#FEF4E2'], ['#78350F', '#F2EBDC'], ['#FFFEFA', '#B45309'], ['#FFFEFA', '#9B2C26'],
            ['#9B2C26', '#F9ECEA'], ['#356E46', '#FFFEFA'], ['#2F5D62', '#E6F0F0'],
        ];

        foreach ($pairs as [$fg, $bg]) {
            $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio($fg, $bg), "{$fg} di atas {$bg}");
        }
    }

    public function test_guest_login_and_register_render_pos_pattern_and_public_catalog_link(): void
    {
        $componentsCss = (string) file_get_contents(resource_path('css/components.css'));
        $this->assertStringContainsString("url('../../public/images/elemen/pola-pos.svg')", $componentsCss);

        foreach (['/login', '/member/daftar'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('pola-pos pointer-events-none fixed inset-0 opacity-7', false)
                ->assertSee('Lihat Katalog')
                ->assertSee('href="' . route('home') . '"', false);
        }
    }

    public function test_no_native_select_or_browser_dialog_remains_and_custom_dropdown_renders(): void
    {
        foreach ($this->projectFiles(resource_path('views'), ['php']) as $viewFile) {
            $this->assertDoesNotMatchRegularExpression(
                '/<select\b/i',
                (string) file_get_contents($viewFile),
                "Masih ada <select> bawaan di {$viewFile}",
            );
        }

        $dialogPattern = '/(?<![\w$.])(?:window\.)?(?:alert|confirm|prompt)\s*\(/';
        foreach (array_merge($this->projectFiles(resource_path(), ['php', 'js', 'css'])) as $sourceFile) {
            $this->assertDoesNotMatchRegularExpression($dialogPattern, (string) file_get_contents($sourceFile));
        }

        Category::factory()->create(['name' => 'Anyaman Pantai']);
        $member = Member::factory()->create();

        $this->get('/')->assertOk()->assertSee('role="combobox"', false)->assertDontSee('<select', false);
        $this->actingAs($member, 'member')->get('/member/katalog')->assertOk()->assertSee('role="listbox"', false);
    }

    public function test_owner_product_screens_render_custom_dropdown_and_validation_error(): void
    {
        Category::factory()->create(['name' => 'Anyaman Pantai']);
        $owner = User::factory()->pemilik()->create();

        $this->actingAs($owner, 'web')->get('/pemilik/produk')->assertOk()->assertSee('wulitaSelect($el)', false);

        Livewire::actingAs($owner, 'web')
            ->test(Editor::class)
            ->set('form.category_id', '')
            ->call('save')
            ->assertHasErrors(['form.category_id'])
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_cashier_product_grid_is_enlarged_and_ten_cart_items_render_unclipped(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $products = Product::factory()->count(10)->create(['image' => null, 'stock' => 8, 'price' => 35000]);

        $cart = [];
        foreach ($products as $product) {
            $cart[$product->id . '-0'] = ['product_id' => $product->id, 'variant_id' => null, 'qty' => 1];
        }

        $html = $this->actingAs($cashier)
            ->withSession(['kasir.keranjang' => $cart])
            ->get('/kasir/transaksi')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('overflow-y-auto md:overflow-hidden', $html);
        $this->assertStringContainsString('flex items-center gap-2', $html);
        $this->assertStringContainsString(
            'grid grid-cols-2 gap-2 md:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5',
            $html,
        );
        $this->assertStringNotContainsString('lg:grid-cols-3', $html);
        $this->assertStringContainsString('line-clamp-1 xl:line-clamp-2 break-words text-sm font-semibold', $html);
        $this->assertStringContainsString('leading-5 text-wulita-dark', $html);
        $this->assertStringContainsString('title="' . e($products->first()->name) . '"', $html);
        $this->assertStringContainsString('h-10 w-full border border-wulita-border', $html);
        $this->assertDoesNotMatchRegularExpression('/gap-2[^>]*gap-1 rounded-xl p-2 text-left/', $html);
        $this->assertSame(10, substr_count((string) $html, 'wire:key="cart-'));
        $this->assertStringContainsString('flex shrink-0 flex-nowrap items-center justify-between', $html);
        $this->assertStringContainsString('Total Bayar', $html);
        $this->assertStringContainsString('Rp350.000', $html);
    }

    public function test_cashier_transaction_layout_is_rebalanced_for_less_scrolling(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $photoProduct = Product::factory()->create(['image' => 'products/contoh.jpg', 'stock' => 6, 'price' => 45000]);
        $plainProducts = Product::factory()->count(11)->create(['image' => null, 'stock' => 8, 'price' => 30000]);

        $cart = [];
        foreach ($plainProducts->take(4) as $product) {
            $cart[$product->id . '-0'] = ['product_id' => $product->id, 'variant_id' => null, 'qty' => 1];
        }

        $html = (string) $this->actingAs($cashier)
            ->withSession(['kasir.keranjang' => $cart])
            ->get('/kasir/transaksi')
            ->assertOk()
            ->getContent();

        $expected = [
            'h-dvh', 'overflow-y-auto md:overflow-hidden', 'md:w-80 md:shrink-0 lg:w-96 xl:w-106',
            'grid grid-cols-2 gap-2 md:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5',
            'gap-1 rounded-xl p-2 text-left', 'h-11 w-full border border-wulita-border', 'h-full w-full object-cover',
            'whitespace-nowrap text-sm font-bold leading-5 text-wulita-primary-active', 'h-8 w-8 px-0',
            'Subtotal Keranjang', 'Scan QR Member', 'Daftarkan Member Baru', 'Kembalian',
        ];
        foreach ($expected as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertSame(12, substr_count($html, 'wire:click="selectProduct('));
        $this->assertStringNotContainsString('Berikutnya', $html);
        $this->assertStringNotContainsString('aria-label="Navigasi halaman"', $html);
        $this->assertNotNull($photoProduct->id);
    }

    public function test_cashier_pagination_renders_outside_scroll_box_only_when_multi_page(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        Product::factory()->count(21)->create(['image' => null, 'stock' => 5, 'price' => 25000]);

        $txHtml = (string) $this->actingAs($cashier)->get('/kasir/transaksi')->assertOk()->getContent();
        $scrollPos = strpos($txHtml, 'md:overflow-y-auto');
        $footerPos = strpos($txHtml, 'shrink-0 border-t border-wulita-border pt-1');
        $navPos = strpos($txHtml, 'aria-label="Navigasi halaman"');

        $this->assertNotFalse($scrollPos);
        $this->assertNotFalse($footerPos);
        $this->assertNotFalse($navPos);
        $this->assertGreaterThan($scrollPos, $footerPos);
        $this->assertGreaterThan($footerPos, $navPos);
        $this->assertStringContainsString('Berikutnya', $txHtml);

        $shiftHtml = (string) $this->actingAs($cashier)->get('/kasir')->assertOk()->getContent();
        $this->assertStringNotContainsString('md:overflow-hidden', $shiftHtml);
    }

    public function test_cashier_right_panel_is_compacted_for_eight_cart_rows_with_attached_member(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $member = Member::factory()->silver(transactions: 15, points: 480)->create(['name' => 'Ilham Monoarfa']);
        $products = Product::factory()->count(8)->create(['image' => null, 'stock' => 6, 'price' => 25000]);

        $cart = [];
        foreach ($products as $product) {
            $cart[$product->id . '-0'] = ['product_id' => $product->id, 'variant_id' => null, 'qty' => 1];
        }

        $html = (string) $this->actingAs($cashier)
            ->withSession(['kasir.keranjang' => $cart, 'kasir.member_terpilih' => $member->id])
            ->get('/kasir/transaksi')
            ->assertOk()
            ->getContent();

        $expected = [
            'Ilham Monoarfa', '480 poin', 'Ganti', 'Lepas Member',
            'flex shrink-0 flex-nowrap items-center justify-between gap-2',
            'min-w-8 h-8 w-8 px-0', 'min-w-8 h-8 px-2 text-xs',
            'truncate text-xs font-semibold leading-4 text-wulita-dark',
            'Total Bayar', 'Uang Diterima (Rp)', 'Kembalian', 'min-w-11 h-11 px-5 text-sm',
        ];
        foreach ($expected as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertSame(8, substr_count($html, 'wire:key="cart-'));
        $this->assertStringNotContainsString('name="phoneInput"', $html);

        session()->put('kasir.member_terpilih', $member->id);
        Livewire::actingAs($cashier, 'web')
            ->test(MemberPicker::class)
            ->assertSee('Ganti')
            ->assertDontSeeHtml('name="phoneInput"')
            ->call('startChangeMember')
            ->assertSeeHtml('name="phoneInput"')
            ->assertSee('Batal')
            ->call('cancelChangeMember')
            ->assertDontSeeHtml('name="phoneInput"')
            ->assertSee('Ilham Monoarfa');
    }

    public function test_orphan_placeholder_views_are_deleted(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/management/placeholder.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/cashier/placeholder.blade.php'));
    }

    private function contrastRatio(string $hexA, string $hexB): float
    {
        $lum = static function (string $hex): float {
            [$r, $g, $b] = array_map(fn (string $c): float => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
            $lin = static fn (float $c): float => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

            return 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
        };

        [$a, $b] = [$lum($hexA), $lum($hexB)];

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    /**
     * @param list<string> $extensions
     * @return list<string>
     */
    private function projectFiles(string $dir, array $extensions): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        foreach ($iterator as $entry) {
            if ($entry->isFile() && in_array($entry->getExtension(), $extensions, true)) {
                $files[] = $entry->getPathname();
            }
        }

        return $files;
    }
}
