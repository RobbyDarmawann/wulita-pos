<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Enums\Level;

// Menyimpan definisi katalog kerajinan Gorontalo dan member demo agar DemoSeeder tetap ringkas (Bagian 6).
class DemoCatalogDefinitions
{
    public function __construct(
        private readonly DemoProductDescriptions $descriptions = new DemoProductDescriptions(),
    ) {
    }

    /** @return list<array{slug: string, name: string}> */
    public function categories(): array
    {
        return [
            ['slug' => 'anyaman', 'name' => 'Anyaman'],
            ['slug' => 'rajut-dan-karawo', 'name' => 'Rajut & Karawo'],
            ['slug' => 'aksesori-kayu-dan-manik', 'name' => 'Aksesori Kayu & Manik'],
        ];
    }

    /** @return list<array<string, mixed>> */
    public function products(): array
    {
        $tuples = array_merge(
            $this->anyamanTuples(),
            $this->rajutTuples(),
            $this->aksesoriTuples(),
        );

        return array_map(fn (array $row): array => $this->mapTuple($row), $tuples);
    }

    /** @return list<array{phone: string, name: string, code: string, transactions: int, points: int}> */
    public function members(): array
    {
        return [
            ['phone' => '081200000001', 'name' => 'Ayu Hulontalo', 'code' => 'WLT-DEMO01',
                'transactions' => 3, 'points' => 120],
            ['phone' => '081200000002', 'name' => 'Ilham Monoarfa', 'code' => 'WLT-DEMO02',
                'transactions' => 15, 'points' => 480],
            ['phone' => '081200000003', 'name' => 'Dewi Katili', 'code' => 'WLT-DEMO03',
                'transactions' => 35, 'points' => 1500],
        ];
    }

    /** @return list<array<int, mixed>> */
    private function anyamanTuples(): array
    {
        return [
            ['anyaman', 'tas-anyaman-pandan-karawo', 'Tas Anyaman Pandan Karawo',
                150_000, 135_000, 0, 1200, Level::Gold,
                [['Natural Gading', null, 10], ['Cokelat Tanah', null, 8]]],
            ['anyaman', 'peci-upia-karanji-gorontalo', 'Peci Upia Karanji Gorontalo',
                85_000, null, 0, null, Level::Bronze,
                [['Ukuran M', null, 12], ['Ukuran L', null, 14], ['Ukuran XL', 90_000, 4]]],
            ['anyaman', 'keranjang-rotan-bele-bulat', 'Keranjang Rotan Bele Bulat',
                110_000, null, 10, null, Level::Bronze, []],
            ['anyaman', 'dompet-anyam-eceng-gondok', 'Dompet Anyam Eceng Gondok',
                65_000, 55_000, 16, null, Level::Bronze, []],
            ['anyaman', 'tatakan-piring-lontar-set', 'Tatakan Piring Lontar Set',
                45_000, null, 3, null, Level::Bronze, []],
        ];
    }

    /** @return list<array<int, mixed>> */
    private function rajutTuples(): array
    {
        return [
            ['rajut-dan-karawo', 'gelang-tenun-hulontalo', 'Gelang Tenun Hulontalo',
                35_000, null, 0, 90, Level::Bronze,
                [['Merah Marun', null, 15], ['Amber Hangat', null, 12]]],
            ['rajut-dan-karawo', 'selendang-sulam-karawo-cengkeh', 'Selendang Sulam Karawo Motif Cengkeh',
                185_000, null, 8, null, Level::Bronze, []],
            ['rajut-dan-karawo', 'topi-rajut-katun-tropis', 'Topi Rajut Katun Tropis',
                75_000, null, 14, null, Level::Bronze, []],
            ['rajut-dan-karawo', 'pouch-rajut-motif-pinang', 'Pouch Rajut Motif Pinang',
                50_000, null, 18, 250, Level::Silver, []],
        ];
    }

    /** @return list<array<int, mixed>> */
    private function aksesoriTuples(): array
    {
        return [
            ['aksesori-kayu-dan-manik', 'kalung-liontin-tempurung-ukir', 'Kalung Liontin Tempurung Ukir',
                70_000, null, 15, null, Level::Bronze, []],
            ['aksesori-kayu-dan-manik', 'gantungan-kunci-miniatur-bele', 'Gantungan Kunci Miniatur Bele',
                20_000, null, 25, 60, Level::Bronze, []],
            ['aksesori-kayu-dan-manik', 'bros-kayu-hitam-sulam-karawo', 'Bros Kayu Hitam Sulam Karawo',
                40_000, null, 2, null, Level::Bronze, []],
        ];
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<string, mixed>
     */
    private function mapTuple(array $row): array
    {
        return [
            'category' => $row[0], 'slug' => $row[1], 'name' => $row[2],
            'description' => $this->descriptions->forSlug((string) $row[1]),
            'price' => $row[3], 'discount_price' => $row[4], 'stock' => $row[5],
            'point_price' => $row[6], 'min_level' => $row[7], 'variants' => $row[8],
        ];
    }
}
