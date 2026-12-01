<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Member\Transactions as MemberTransactions;
use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoOperationalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionReadinessAndLiveAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_member_catalogs_stay_identical_even_after_both_seeders(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => DemoOperationalSeeder::class])->assertExitCode(0);

        $this->assertSame(12, Product::query()->count());
        $guestHtml = (string) $this->get('/')->assertOk()->getContent();

        $member = Member::query()->where('phone', '081200000002')->firstOrFail();
        $memberHtml = (string) $this->actingAs($member, 'member')
            ->get('/member/katalog')
            ->assertOk()
            ->getContent();

        $expected = [
            'Kalung Liontin Tempurung Ukir', 'Rp70.000',
            'Rp55.000', 'Rp65.000', 'Rp135.000', 'Rp150.000',
        ];
        foreach ($expected as $s) {
            $this->assertStringContainsString($s, $guestHtml);
            $this->assertStringContainsString($s, $memberHtml);
        }
        $this->assertStringNotContainsString('dari 18 data', $guestHtml);
        $this->assertStringNotContainsString('dari 18 data', $memberHtml);
        $this->assertStringNotContainsString('Stok ', $guestHtml);
        $this->assertStringContainsString('Stok ', $memberHtml);
    }

    public function test_demo_seeder_populates_member_transaction_history_matching_counters(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])->assertExitCode(0);

        $ilham = Member::query()->where('phone', '081200000002')->firstOrFail();
        $html = (string) $this->actingAs($ilham, 'member')
            ->get('/member/transaksi')
            ->assertOk()
            ->assertDontSee('Belum ada transaksi belanja')
            ->getContent();

        $this->assertSame(15, substr_count($html, 'Lihat Rincian Item'));

        $latest = Transaction::query()->where('member_id', $ilham->id)->latest('created_at')->firstOrFail();
        Livewire::actingAs($ilham, 'member')
            ->test(MemberTransactions::class)
            ->call('toggleDetail', $latest->id)
            ->assertSee('Gantungan Kunci Miniatur Bele');
    }

    public function test_dashboard_chart_prevents_repeating_rp1_ticks_when_revenue_is_zero(): void
    {
        $js = (string) file_get_contents(resource_path('js/modules/dashboard-chart.js'));

        $this->assertStringContainsString('suggestedMax: hasPositiveValues ? undefined : 100000', $js);
        $this->assertStringContainsString('stepSize: hasPositiveValues ? undefined : 25000', $js);
        $this->assertStringContainsString('precision: 0', $js);
    }

    public function test_login_fits_above_fold_and_member_area_is_desktop_responsive_with_denied_checks(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('py-4 md:py-6', false)
            ->assertSee('max-w-48', false)
            ->assertSee('Lihat Katalog');

        $this->get('/member/katalog')->assertRedirect('/login');
        $owner = User::factory()->pemilik()->create();
        $this->actingAs($owner, 'web')->get('/member/katalog')->assertForbidden();
        auth()->guard('web')->logout();

        Product::factory()->create();
        $member = Member::factory()->silver(transactions: 15, points: 480)->create();
        $this->actingAs($member, 'member')
            ->get('/member')
            ->assertOk()
            ->assertSee('lg:max-w-7xl lg:px-6', false)
            ->assertSee('Menu member utama', false)
            ->assertSee('bg-wulita-surface-warm lg:hidden', false)
            ->assertSee('lg:grid-cols-12', false);

        $this->actingAs($member, 'member')
            ->get('/member/katalog')
            ->assertOk()
            ->assertSee('grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-4', false);
    }

    public function test_env_example_and_azure_runbook_contain_production_session_and_safety_rules(): void
    {
        $envExample = (string) file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString('APP_DEBUG=false', $envExample);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $envExample);
        $this->assertStringContainsString('SESSION_HTTP_ONLY=true', $envExample);

        $runbook = (string) file_get_contents(base_path('DEPLOY-AZURE.md'));
        foreach ([
            'Ubuntu Server 24.04 LTS', 'Standard_B1s', 'composer install --no-dev --optimize-autoloader',
            'php artisan migrate --force', 'php artisan tinker', 'certbot --nginx',
            'SESSION_SECURE_COOKIE=false', 'SESSION_SECURE_COOKIE=true', 'migrate:rollback',
        ] as $needle) {
            $this->assertStringContainsString($needle, $runbook);
        }
    }
}
