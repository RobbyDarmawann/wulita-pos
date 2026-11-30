<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BrandAssetsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function brandFiles(): array
    {
        $files = [
            'favicon.svg', 'favicon.ico', 'apple-touch-icon.png',
            'images/logo-wulita.png', 'images/ikon-wulita.png',
            'images/elemen/pemisah-manik.svg', 'images/elemen/sudut-manik.svg', 'images/elemen/pola-manik.svg',
            'images/elemen/gelang-manik.svg', 'images/elemen/kura-kura-garis.svg',
            'images/elemen/liontin-bintang.svg',
            'images/elemen/pola-pos.svg', 'images/elemen/struk-belanja.svg', 'images/elemen/pemisah-struk.svg',
        ];

        return array_combine($files, array_map(fn (string $file) => [$file], $files));
    }

    public function test_elemen_folder_contains_exactly_the_nine_final_svg_files(): void
    {
        $found = array_map('basename', glob(public_path('images/elemen/*')));
        sort($found);

        $this->assertSame([
            'gelang-manik.svg', 'kura-kura-garis.svg', 'liontin-bintang.svg',
            'pemisah-manik.svg', 'pemisah-struk.svg', 'pola-manik.svg',
            'pola-pos.svg', 'struk-belanja.svg', 'sudut-manik.svg',
        ], $found);
    }

    public function test_guest_pages_have_pos_pattern_layer_at_opacity_007(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('pola-pos pointer-events-none fixed inset-0 opacity-7', false);

        $html = view('errors.404')->render();
        $this->assertStringContainsString('pola-pos pointer-events-none fixed inset-0 opacity-7', $html);
    }

    public function test_area_layouts_have_pos_pattern_layer_at_opacity_005(): void
    {
        $layer = 'pola-pos pointer-events-none absolute inset-0 opacity-5';

        foreach (['pemilik', 'kasir'] as $role) {
            $user = User::factory()->{$role}()->create();
            $this->actingAs($user)->get("/{$role}")->assertOk()->assertSee($layer, false);
        }

        $rendered = Blade::render('<x-layouts::member title="Uji">isi</x-layouts::member>');
        $this->assertStringContainsString($layer, $rendered);
    }

    public function test_login_panel_keeps_bead_pattern_separate_from_page_pos_pattern(): void
    {
        $html = $this->get('/login')->getContent();

        $this->assertStringContainsString('pola-manik absolute inset-0 opacity-10', $html);
        $this->assertStringContainsString('pola-pos', $html);
    }

    public function test_logo_file_is_the_trimmed_991x822_version(): void
    {
        $this->assertSame([991, 822], array_slice(getimagesize(public_path('images/logo-wulita.png')), 0, 2));
        $this->assertFileDoesNotExist(public_path('images/logo-wulita-pangkas.png'));
    }

    public function test_logo_has_transparent_background(): void
    {
        $logo = imagecreatefrompng(public_path('images/logo-wulita.png'));
        $corners = [[2, 2], [988, 2], [2, 819], [988, 819]];

        foreach ($corners as [$x, $y]) {
            $this->assertSame(127, (imagecolorat($logo, $x, $y) >> 24) & 127, "Sudut ($x,$y) harus transparan penuh.");
        }

        // Tinta harus tetap solid dalam jumlah besar; latar harus hilang (bukan sekadar sudutnya).
        $solid = $clear = 0;
        for ($y = 0; $y < 822; $y += 4) {
            for ($x = 0; $x < 991; $x += 4) {
                $alpha = (imagecolorat($logo, $x, $y) >> 24) & 127;
                $solid += $alpha === 0 ? 1 : 0;
                $clear += $alpha === 127 ? 1 : 0;
            }
        }

        $this->assertGreaterThan(3000, $solid, 'Tinta logo harus tetap solid.');
        $this->assertGreaterThan(20000, $clear, 'Latar logo harus transparan.');
    }

    public function test_full_logo_is_shown_in_natural_ratio_without_cropping(): void
    {
        $html = Blade::render("@include('partials.brand-logo', ['variant' => 'full'])");

        $this->assertStringContainsString('width="991"', $html);
        $this->assertStringContainsString('height="822"', $html);
        $this->assertStringContainsString('h-auto w-full', $html);
        $this->assertStringNotContainsString('object-cover', $html);
        $this->assertStringNotContainsString('aspect-4/3', $html);
    }

    public function test_sidebar_logo_variant_has_no_cropping_classes(): void
    {
        $html = Blade::render("@include('partials.brand-logo', ['variant' => 'sidebar'])");

        $this->assertStringNotContainsString('object-cover', $html);
        $this->assertStringNotContainsString('aspect-4/3', $html);
        $this->assertStringContainsString('images/ikon-wulita.png', $html);
    }

    public function test_pos_pattern_css_class_exists_in_components_css(): void
    {
        $css = file_get_contents(resource_path('css/components.css'));

        $this->assertStringContainsString("url('/images/elemen/pola-pos.svg')", $css);
        $this->assertStringContainsString('.pola-pos', $css);
    }

    #[DataProvider('brandFiles')]
    public function test_brand_file_exists_and_is_not_empty(string $file): void
    {
        $this->assertFileExists(public_path($file));
        $this->assertGreaterThan(0, filesize(public_path($file)));
    }

    public function test_login_page_shows_logo_divider_pattern_and_favicons(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('images/logo-wulita.png', false)
            ->assertSee('images/elemen/pemisah-manik.svg', false)
            ->assertSee('pola-manik', false)
            ->assertSee('opacity-10', false)
            ->assertSee('favicon.svg', false)
            ->assertSee('apple-touch-icon.png', false);
    }

    public function test_sidebar_and_mobile_bar_use_logo_instead_of_placeholder_text(): void
    {
        foreach (['pemilik', 'kasir'] as $role) {
            $user = User::factory()->{$role}()->create();
            $html = $this->actingAs($user)->get("/{$role}")->assertOk()->getContent();

            $this->assertStringContainsString('images/logo-wulita.png', $html);
            $this->assertStringContainsString('images/ikon-wulita.png', $html);
            $this->assertStringNotContainsString('>Wulita Handmade</span>', $html);
        }
    }

    public function test_member_layout_shows_logo(): void
    {
        $html = Blade::render('<x-layouts::member title="Uji">isi</x-layouts::member>');

        $this->assertStringContainsString('images/logo-wulita.png', $html);
        $this->assertStringContainsString('<html lang="id">', $html);
    }

    public function test_empty_state_uses_bracelet_illustration_by_default(): void
    {
        $html = Blade::render('<x-ui.empty-state>Belum ada produk.</x-ui.empty-state>');

        $this->assertStringContainsString('images/elemen/gelang-manik.svg', $html);
        $this->assertStringContainsString('Belum ada produk.', $html);
    }
}
