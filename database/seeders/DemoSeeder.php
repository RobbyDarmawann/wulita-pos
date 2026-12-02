<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Level;
use App\Models\Category;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\Support\DemoCatalogDefinitions;
use Database\Seeders\Support\DemoMemberHistorySeeder;
use Database\Seeders\Support\DemoProductPhotoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// Mengisi data demo siap presentasi secara idempoten & atomik khusus lingkungan lokal (K7, K8).
class DemoSeeder extends Seeder
{
    public const string INITIAL_LEDGER_NOTE = 'Saldo awal demo';

    public function run(): void
    {
        // Seluruh akun & kata sandi demo khusus presentasi lokal; tolak di luar APP_ENV=local (K7).
        if (! app()->isLocal()) {
            throw new RuntimeException('DemoSeeder hanya boleh dijalankan di lingkungan lokal (APP_ENV=local).');
        }

        $photoMap = app(DemoProductPhotoSeeder::class)->seedAvailablePhotos();

        DB::transaction(function () use ($photoMap): void {
            app(StafSeeder::class)->run();
            $definitions = new DemoCatalogDefinitions();
            $categories = $this->seedCategories($definitions->categories());
            $this->seedProducts($categories, $definitions->products(), $photoMap);
            $this->seedMembers($definitions->members());
            app(DemoMemberHistorySeeder::class)->seed();
        });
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
     * @param  array<string, Category>  $categories
     * @param  list<array<string, mixed>>  $products
     * @param  array<string, string>  $photoMap
     */
    private function seedProducts(array $categories, array $products, array $photoMap): void
    {
        foreach ($products as $row) {
            $product = $this->upsertProduct($categories[$row['category']]->id, $row, $photoMap[$row['slug']] ?? null);
            $this->syncVariants($product, $row['variants']);
        }
    }

    /** @param array<string, mixed> $row */
    private function upsertProduct(int $categoryId, array $row, ?string $imagePath): Product
    {
        // firstOrNew + forceFill agar idempoten tanpa membuka kolom stok/penukaran di $fillable (K5).
        $product = Product::query()->firstOrNew(['slug' => $row['slug']]);
        $product->forceFill([
            'category_id' => $categoryId,
            'name' => $row['name'],
            'description' => $row['description'],
            'price' => $row['price'],
            'discount_price' => $row['discount_price'],
            'image' => $imagePath,
            'stock' => $row['stock'],
            'is_redeemable' => $row['point_price'] !== null,
            'point_price' => $row['point_price'],
            'min_level' => $row['min_level'],
        ])->save();

        return $product;
    }

    /** @param list<array{0: string, 1: ?int, 2: int}> $variants */
    private function syncVariants(Product $product, array $variants): void
    {
        foreach ($variants as [$name, $price, $stock]) {
            ProductVariant::query()
                ->firstOrNew(['product_id' => $product->id, 'name' => $name])
                ->forceFill(['price' => $price, 'stock' => $stock])
                ->save();
        }
    }

    /**
     * @param  list<array{phone: string, name: string, code: string, transactions: int, points: int}>  $members
     */
    private function seedMembers(array $members): void
    {
        foreach ($members as $row) {
            $this->upsertMemberWithInitialLedger($row);
        }
    }

    /**
     * @param  array{phone: string, name: string, code: string, transactions: int, points: int}  $row
     */
    private function upsertMemberWithInitialLedger(array $row): void
    {
        // Kata sandi demo "member123" khusus lokal/presentasi (K7); otomatis di-hash lewat cast model.
        $member = Member::query()->firstOrNew(['phone' => $row['phone']]);
        $txCount = max($row['transactions'], (int) $member->total_transactions);
        $member->forceFill([
            'name' => $row['name'],
            'password' => 'member123',
            'member_code' => $row['code'],
            'total_transactions' => $txCount,
            'level' => Level::fromTransactions($txCount),
            'points_balance' => (int) ($member->points_balance ?? 0),
        ])->save();

        PointHistory::query()->firstOrNew([
            'member_id' => $member->id,
            'description' => self::INITIAL_LEDGER_NOTE,
            'transaction_id' => null,
            'redemption_id' => null,
        ])->forceFill(['amount' => $row['points']])->save();

        $member->forceFill(['points_balance' => (int) $member->pointHistories()->sum('amount')])->save();
    }
}
