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
        ];

        return array_combine($files, array_map(fn (string $file) => [$file], $files));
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
