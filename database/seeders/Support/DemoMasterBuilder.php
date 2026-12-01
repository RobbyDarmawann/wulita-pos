<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Enums\Level;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\StafSeeder;
use Illuminate\Support\Facades\Hash;

// Menyiapkan staf, 12 produk kanonik DemoCatalogDefinitions, dan 6 member awal untuk simulasi 21 hari.
class DemoMasterBuilder
{
    /** @return array<string, mixed> */
    public function build(): array
    {
        app(StafSeeder::class)->run();
        $kasir1 = User::query()->where('username', 'kasir1')->firstOrFail();
        // forceFill dipakai di seeder lokal karena role & is_active di luar $fillable (K5, K7).
        $kasir2 = User::query()->firstOrNew(['username' => 'kasir2']);
        $kasir2->forceFill([
            'name' => 'Kasir 2', 'email' => 'kasir2@wulita.test',
            'password' => 'password', 'role' => Role::Kasir, 'is_active' => true,
        ])->save();

        $definitions = new DemoCatalogDefinitions();
        $categories = $this->seedCategories($definitions->categories());

        return [
            'cashiers' => ['kasir1' => $kasir1, 'kasir2' => $kasir2],
            'skus' => $this->seedProducts($categories, $definitions->products()),
            'members' => $this->seedMembers(),
        ];
    }

    /**
     * @param  list<array{slug: string, name: string}>  $rows
     * @return array<string, Category>
     */
    private function seedCategories(array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[$row['slug']] = Category::query()->updateOrCreate(
                ['slug' => $row['slug']],
                ['name' => $row['name'], 'image' => null],
            );
        }

        return $map;
    }

    /**
     * @param  array<string, Category>  $cats
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, array{product: Product, variant: ?ProductVariant}>
     */
    private function seedProducts(array $cats, array $rows): array
    {
        $skus = [];
        $skuMap = $this->simulationSkuMap();
        foreach ($rows as $row) {
            $cfg = $skuMap[$row['slug']] ?? [];
            $product = $this->upsertProduct($cats[$row['category']]->id, $row, $cfg['stock'] ?? null);
            foreach ($row['variants'] as [$vName, $vPrice, $vStock]) {
                $vCfg = $cfg['variants'][$vName] ?? null;
                $variant = ProductVariant::query()->firstOrNew(['product_id' => $product->id, 'name' => $vName]);
                $variant->forceFill(['price' => $vPrice, 'stock' => $vCfg[1] ?? $vStock])->save();
                if ($vCfg !== null) {
                    $skus[$vCfg[0]] = ['product' => $product, 'variant' => $variant];
                }
            }
            if (isset($cfg['key'])) {
                $skus[$cfg['key']] = ['product' => $product, 'variant' => null];
            }
        }

        return $skus;
    }

    /** @param array<string, mixed> $row */
    private function upsertProduct(int $catId, array $row, ?int $simStock): Product
    {
        // Memakai definisi harga & promo yang sama persis dengan DemoSeeder agar katalog tidak pernah terbelah.
        $product = Product::query()->firstOrNew(['slug' => $row['slug']]);
        $product->forceFill([
            'category_id' => $catId, 'name' => $row['name'], 'description' => $row['description'],
            'price' => $row['price'], 'discount_price' => $row['discount_price'], 'image' => null,
            'stock' => $simStock ?? $row['stock'], 'is_redeemable' => $row['point_price'] !== null,
            'point_price' => $row['point_price'], 'min_level' => $row['min_level'],
        ])->save();

        return $product;
    }

    /** @return array<string, array<string, mixed>> */
    private function simulationSkuMap(): array
    {
        return [
            'gelang-tenun-hulontalo' => ['variants' => ['Merah Marun' => ['v1a', 85], 'Amber Hangat' => ['v1b', 80]]],
            'peci-upia-karanji-gorontalo' => ['variants' => [
                'Ukuran M' => ['v2a', 90], 'Ukuran L' => ['v2b', 95], 'Ukuran XL' => ['v2c', 80],
            ]],
            'tas-anyaman-pandan-karawo' => [
                'variants' => ['Natural Gading' => ['v3a', 70], 'Cokelat Tanah' => ['v3b', 40]],
            ],
            'keranjang-rotan-bele-bulat' => ['key' => 'p4', 'stock' => 100],
            'pouch-rajut-motif-pinang' => ['key' => 'p5', 'stock' => 85],
            'dompet-anyam-eceng-gondok' => ['key' => 'p6', 'stock' => 120],
            'topi-rajut-katun-tropis' => ['key' => 'p7', 'stock' => 110],
            'gantungan-kunci-miniatur-bele' => ['key' => 'p8', 'stock' => 120],
            'tatakan-piring-lontar-set' => ['key' => 'p9', 'stock' => 42],
            'bros-kayu-hitam-sulam-karawo' => ['key' => 'p10', 'stock' => 40],
        ];
    }

    /** @return array<string, Member> */
    private function seedMembers(): array
    {
        $hashedPassword = Hash::make('member123');
        $rows = [
            ['m1', '081299990001', 'Siti Rahmawati', 'WLT-DM0001'],
            ['m2', '081299990002', 'Mohamad Ilham Gobel', 'WLT-DM0002'],
            ['m3', '081299990003', 'Nurul Fadilah Monoarfa', 'WLT-DM0003'],
            ['m4', '081299990004', 'Hendrik Katili', 'WLT-DM0004'],
            ['m5', '081299990005', 'Kartika Uno', 'WLT-DM0005'],
            ['m6', '081299990006', 'Rizki Botutihe', 'WLT-DM0006'],
        ];

        $members = [];
        foreach ($rows as [$key, $phone, $name, $code]) {
            $member = new Member();
            $member->forceFill([
                'name' => $name, 'phone' => $phone, 'password' => $hashedPassword,
                'member_code' => $code, 'level' => Level::Bronze, 'points_balance' => 0, 'total_transactions' => 0,
            ])->save();
            $members[$key] = $member;
        }

        return $members;
    }
}
