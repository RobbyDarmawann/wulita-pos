<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function errorPages(): array
    {
        return [
            '403' => [403, 'Akses ditolak'],
            '404' => [404, 'Halaman tidak ditemukan'],
            '419' => [419, 'Sesi habis. Muat ulang halaman lalu coba lagi.'],
            '429' => [429, 'Terlalu banyak permintaan'],
            '500' => [500, 'Terjadi kesalahan pada server'],
            '503' => [503, 'Sedang dalam pemeliharaan'],
        ];
    }

    #[DataProvider('errorPages')]
    public function test_error_page_exists_in_indonesian_with_project_layout(int $code, string $text): void
    {
        $html = view("errors.{$code}")->render();

        $this->assertStringContainsString($text, $html);
        $this->assertStringContainsString('<html lang="id">', $html);
    }

    public function test_unknown_url_shows_indonesian_404_page(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }
}
