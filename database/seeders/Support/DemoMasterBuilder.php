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
use Illuminate\Support\Str;

// Menyiapkan staf, kategori, 10 produk kerajinan Gorontalo, dan 6 member awal untuk simulasi demo.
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
            'name' => 'Kasir 2',
            'email' => 'kasir2@wulita.test',
            'password' => 'password',
            'role' => Role::Kasir,
            'is_active' => true,
        ])->save();

        return [
            'cashiers' => ['kasir1' => $kasir1, 'kasir2' => $kasir2],
            'skus' => $this->seedProducts($this->seedCategories()),
            'members' => $this->seedMembers(),
        ];
    }

    /** @return array<string, Category> */
    private function seedCategories(): array
    {
        $map = [];
        foreach (['Kalung', 'Gelang', 'Gantungan Kunci', 'Tas Anyaman'] as $name) {
            $map[$name] = Category::query()->firstOrCreate(['name' => $name], ['slug' => Str::slug($name)]);
        }

        return $map;
    }

    /**
     * @param  array<string, Category>  $cats
     * @return array<string, array{product: Product, variant: ?ProductVariant}>
     */
    private function seedProducts(array $cats): array
    {
        $skus = [];
        foreach ($this->productSpecs() as $spec) {
            $product = $this->upsertProduct($cats[$spec[1]]->id, $spec);
            if ($spec[8] === []) {
                $skus[$spec[0]] = ['product' => $product, 'variant' => null];
                continue;
            }
            foreach ($spec[8] as [$vKey, $vName, $vStock]) {
                $variant = ProductVariant::query()->firstOrNew(['product_id' => $product->id, 'name' => $vName]);
                $variant->forceFill(['price' => null, 'stock' => $vStock])->save();
                $skus[$vKey] = ['product' => $product, 'variant' => $variant];
            }
        }

        return $skus;
    }

    /** @param array<int, mixed> $spec */
    private function upsertProduct(int $catId, array $spec): Product
    {
        $product = Product::query()->firstOrNew(['name' => $spec[2]]);
        $product->forceFill([
            'category_id' => $catId,
            'slug' => Str::slug($spec[2]),
            'description' => 'Kerajinan tangan khas Gorontalo produksi Wulita Handmade.',
            'price' => $spec[3],
            'discount_price' => $spec[4],
            'image' => null,
            'stock' => $spec[5],
            'is_redeemable' => $spec[6] !== null,
            'point_price' => $spec[6],
            'min_level' => $spec[7],
        ])->save();

        return $product;
    }

    /** @return list<array<int, mixed>> */
    private function productSpecs(): array
    {
        return [
            ['p1', 'Kalung', 'Kalung Manik Karawo', 65_000, null, 0, 65, Level::Silver,
                [['v1a', 'Cokelat Kayu', 80], ['v1b', 'Amber Hangat', 75]]],
            ['p2', 'Gelang', 'Gelang Tenun Hulontalo', 35_000, null, 0, 35, Level::Bronze,
                [['v2a', 'Ukuran Kecil', 90], ['v2b', 'Ukuran Sedang', 95], ['v2c', 'Ukuran Besar', 80]]],
            ['p3', 'Tas Anyaman', 'Tas Anyaman Pandan Karawo', 145_000, 135_000, 0, 140, Level::Gold,
                [['v3a', 'Natural Gading', 70], ['v3b', 'Marun Tanah', 44]]],
            ['p4', 'Kalung', 'Kalung Etnik Biji Palem', 55_000, null, 100, null, Level::Bronze, []],
            ['p5', 'Kalung', 'Kalung Liontin Tempurung Ukir', 75_000, 68_000, 85, 70, Level::Silver, []],
            ['p6', 'Gelang', 'Gelang Manik Polahi', 28_000, null, 120, null, Level::Bronze, []],
            ['p7', 'Gelang', 'Gelang Anyam Rotan Halus', 32_000, null, 110, null, Level::Bronze, []],
            ['p8', 'Gantungan Kunci', 'Gantungan Kunci Upia Karanji', 20_000, null, 120, 25, Level::Bronze, []],
            ['p9', 'Gantungan Kunci', 'Gantungan Kunci Miniatur Bele', 25_000, null, 42, null, Level::Bronze, []],
            ['p10', 'Tas Anyaman', 'Tas Anyaman Eceng Gondok', 120_000, null, 40, null, Level::Bronze, []],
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
                'name' => $name,
                'phone' => $phone,
                'password' => $hashedPassword,
                'member_code' => $code,
                'level' => Level::Bronze,
                'points_balance' => 0,
                'total_transactions' => 0,
            ])->save();
            $members[$key] = $member;
        }

        return $members;
    }
}
