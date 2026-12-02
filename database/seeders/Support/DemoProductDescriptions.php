<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

// Menyimpan 12 deskripsi lengkap dari data-detail-produk-11h.md agar DemoCatalogDefinitions tetap <= 150 baris.
class DemoProductDescriptions
{
    public function forSlug(string $slug): string
    {
        return $this->all()[$slug] ?? '';
    }

    /** @return array<string, string> */
    private function all(): array
    {
        return [
            ...$this->anyaman(),
            ...$this->rajut(),
            ...$this->aksesori(),
        ];
    }

    /** @return array<string, string> */
    private function anyaman(): array
    {
        return [
            'tas-anyaman-pandan-karawo' => 'Tas jinjing yang dianyam rapat dari daun pandan pilihan, dipercantik '
                . 'sulaman karawo cabut benang yang dikerjakan tangan satu per satu. Bagian dalam berlapis kain '
                . 'dengan satu kantong kecil; pegangan anyaman tebal, nyaman digenggam dan cukup kuat untuk '
                . 'kebutuhan harian. Ukuran kurang-lebih 32 × 12 × 26 cm. Perawatan: simpan di tempat kering, '
                . 'lap dengan kain lembap bila kotor, jangan direndam.',
            'peci-upia-karanji-gorontalo' => 'Upia karanji adalah kopiah khas Gorontalo yang dianyam dari serat '
                . 'batang mintu dengan pola lubang udara khas, membuat kepala tetap sejuk saat dipakai beribadah '
                . 'maupun acara resmi. Tersedia ukuran M, L, dan XL; lingkar kepala kurang-lebih M 56 cm, '
                . 'L 58 cm, XL 60 cm. Perawatan: angin-anginkan sesudah dipakai, jauhkan dari air agar anyaman '
                . 'tidak melar.',
            'keranjang-rotan-bele-bulat' => 'Keranjang bulat dari rotan lokal Gorontalo yang dianyam rapat dan '
                . 'diperkuat ikatan tepi, cocok untuk menyimpan buah, perlengkapan jahit, atau sebagai hiasan meja '
                . 'bergaya alami. Diameter kurang-lebih 28 cm, tinggi 18 cm. Perawatan: cukup dilap kering atau '
                . 'dibersihkan dengan sikat lembut; hindari tempat lembap agar rotan tidak berjamur.',
            'dompet-anyam-eceng-gondok' => 'Dompet tangan dari anyaman serat eceng gondok yang dipanen dari Danau '
                . 'Limboto — sekaligus membantu mengurangi gulma danau. Dilengkapi ritsleting, lapisan kain katun '
                . 'di bagian dalam, dan tali pergelangan pendek. Ukuran kurang-lebih 20 × 4 × 11 cm, muat telepon '
                . 'genggam dan uang tunai. Perawatan: lap dengan kain lembap, keringkan di tempat teduh.',
            'tatakan-piring-lontar-set' => 'Satu set berisi dua tatakan piring dari anyaman daun lontar berwarna '
                . 'alami, melindungi meja dari panas piring dan membuat tampilan hidangan lebih hangat dan '
                . 'tradisional. Diameter masing-masing kurang-lebih 25 cm. Perawatan: lap kering sesudah dipakai; '
                . 'bila terkena kuah, bilas cepat dan jemur sampai benar-benar kering.',
        ];
    }

    /** @return array<string, string> */
    private function rajut(): array
    {
        return [
            'gelang-tenun-hulontalo' => 'Gelang tenun dari benang katun dengan motif geometris khas Hulontalo, '
                . 'ditutup simpul geser sehingga ukurannya dapat disesuaikan dengan pergelangan. Ringan dan nyaman '
                . 'dipakai harian, cocok juga sebagai oleh-oleh khas Gorontalo. Tersedia warna Merah Marun dan '
                . 'Amber Hangat. Perawatan: hindari parfum dan air berlebih agar warna tenun awet.',
            'selendang-sulam-karawo-cengkeh' => 'Selendang tenun halus yang dihias sulaman karawo — teknik cabut '
                . 'dan sulam benang khas Gorontalo yang diakui sebagai warisan budaya — dengan motif bunga '
                . 'cengkeh, rempah kebanggaan daerah. Ukuran kurang-lebih 180 × 55 cm; dapat dipakai sebagai '
                . 'selendang bahu, hijab, atau pelengkap busana resmi. Perawatan: cuci tangan dengan air dingin '
                . 'dan sabun lembut, jemur di tempat teduh, setrika suhu rendah.',
            'topi-rajut-katun-tropis' => 'Topi rajut tangan dari benang katun lembut berwarna gading, berpori '
                . 'sehingga tetap sejuk dipakai di cuaca tropis Gorontalo. Lingkar kepala kurang-lebih 56–58 cm '
                . 'dengan rajutan yang lentur mengikuti bentuk kepala. Perawatan: cuci tangan, keringkan dengan '
                . 'cara diangin-anginkan di atas permukaan datar agar bentuknya terjaga.',
            'pouch-rajut-motif-pinang' => 'Pouch rajut tangan bermotif pinang dengan ritsleting halus dan lapisan '
                . 'dalam, pas untuk menyimpan gawai, kabel, kosmetik, atau perlengkapan kecil di dalam tas. '
                . 'Ukuran kurang-lebih 19 × 3 × 12 cm. Produk ini juga dapat ditukar dengan poin member '
                . '(250 poin, level minimum Silver). Perawatan: cuci tangan bila kotor, keringkan di tempat teduh.',
        ];
    }

    /** @return array<string, string> */
    private function aksesori(): array
    {
        return [
            'kalung-liontin-tempurung-ukir' => 'Kalung dengan liontin tempurung kelapa yang diukir tangan satu '
                . 'per satu — tidak ada dua ukiran yang persis sama — digantung pada tali kulit sintetis yang '
                . 'dapat disesuaikan panjangnya (kurang-lebih 45–55 cm). Ringan dan cocok untuk gaya kasual '
                . 'maupun etnik. Perawatan: lap liontin dengan kain kering; sesekali olesi sedikit minyak kelapa '
                . 'agar tempurung tetap mengilap.',
            'gantungan-kunci-miniatur-bele' => 'Gantungan kunci dari kayu ringan yang dibentuk menyerupai bele, '
                . 'rumah adat Dulohupa Gorontalo dengan atap menjulangnya yang khas. Ukuran kurang-lebih '
                . '6 × 5 cm, dilengkapi ring besi yang kokoh. Cocok sebagai oleh-oleh kecil khas Gorontalo. '
                . 'Produk ini juga dapat ditukar dengan poin member (60 poin, semua level). Perawatan: cukup lap '
                . 'kering.',
            'bros-kayu-hitam-sulam-karawo' => 'Bros berbingkai kayu hitam lokal yang di tengahnya dipasang '
                . 'potongan kain sulam karawo asli, memadukan kerajinan kayu dan sulam khas Gorontalo dalam satu '
                . 'aksesori kecil. Diameter kurang-lebih 4 cm dengan peniti logam di bagian belakang. Cocok '
                . 'disematkan pada kebaya, blazer, atau hijab. Perawatan: simpan terpisah dari aksesori lain '
                . 'agar permukaan kayu tidak tergores.',
        ];
    }
}
