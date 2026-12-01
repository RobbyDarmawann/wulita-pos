<?php

namespace Tests\Feature;

use App\Actions\Shift\OpenShift;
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

        $this->assertStringContainsString('lg:grid-cols-3 2xl:grid-cols-4', $html);
        $this->assertStringNotContainsString('2xl:grid-cols-5', $html);
        $this->assertStringContainsString('text-base font-semibold text-wulita-dark', $html);
        $this->assertStringContainsString('h-16 w-full border border-wulita-border', $html);
        $this->assertSame(10, substr_count((string) $html, 'wire:key="cart-'));
        $this->assertStringContainsString('flex shrink-0 flex-wrap items-center justify-between', $html);
        $this->assertStringContainsString('Total Bayar', $html);
        $this->assertStringContainsString('Rp350.000', $html);
    }

    public function test_cashier_transaction_layout_is_rebalanced_for_less_scrolling(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $photoProduct = Product::factory()->create(['image' => 'products/contoh.jpg', 'stock' => 6, 'price' => 45000]);
        $plainProducts = Product::factory()->count(4)->create(['image' => null, 'stock' => 8, 'price' => 30000]);

        $cart = [];
        foreach ($plainProducts as $product) {
            $cart[$product->id . '-0'] = ['product_id' => $product->id, 'variant_id' => null, 'qty' => 1];
        }

        $html = (string) $this->actingAs($cashier)
            ->withSession(['kasir.keranjang' => $cart])
            ->get('/kasir/transaksi')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('h-dvh', $html);
        $this->assertStringContainsString('md:w-80 md:shrink-0 lg:w-96 xl:w-106', $html);
        $this->assertStringContainsString('grid grid-cols-2 gap-2 lg:grid-cols-3 2xl:grid-cols-4', $html);
        $this->assertStringContainsString('gap-1 rounded-xl p-2 md:px-3 md:py-2', $html);
        $this->assertStringContainsString('h-20 w-full border border-wulita-border', $html);
        $this->assertStringContainsString('text-base font-bold text-wulita-primary-active', $html);
        $this->assertStringContainsString('h-11 w-11 px-0', $html);
        $this->assertStringContainsString('Subtotal Keranjang', $html);
        $this->assertStringContainsString('Scan QR Member', $html);
        $this->assertStringContainsString('Daftarkan Member Baru', $html);
        $this->assertStringContainsString('Kembalian', $html);
        $this->assertNotNull($photoProduct->id);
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
