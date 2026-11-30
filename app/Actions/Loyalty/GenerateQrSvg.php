<?php

declare(strict_types=1);

namespace App\Actions\Loyalty;

use InvalidArgumentException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

// Membangkitkan QR Code SVG hitam-di-atas-putih hanya untuk kode server tanpa data pribadi (Bagian 2, K6).
class GenerateQrSvg
{
    public function execute(string $code, int $size = 168): string
    {
        if (! preg_match('/^WLT-[A-Z0-9]{6}$/', $code)) {
            throw new InvalidArgumentException('Isi QR Code hanya boleh berupa kode unik berformat WLT-XXXXXX.');
        }

        // Keluaran SVG hitam-di-atas-putih ber-margin tanpa ekstensi imagick sesuai syarat Bagian 2 SKILL.md.
        $svg = (string) QrCode::size($size)->margin(2)->generate($code);

        return (string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }
}
