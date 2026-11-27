<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\StafSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class StafSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_refuses_to_run_outside_local_environment(): void
    {
        try {
            $this->app->make(StafSeeder::class)->run();
            $this->fail('StafSeeder seharusnya menolak berjalan di luar lingkungan lokal.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('lingkungan lokal', $exception->getMessage());
        }

        $this->assertSame(0, User::query()->count());
    }

    public function test_seeder_is_idempotent_in_local_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->app->make(StafSeeder::class)->run();
        $this->app->make(StafSeeder::class)->run();

        $this->assertSame(2, User::query()->count());
        $owner = User::query()->where('username', 'pemilik')->firstOrFail();
        $cashier = User::query()->where('username', 'kasir1')->firstOrFail();
        $this->assertSame(Role::Pemilik, $owner->role);
        $this->assertSame(Role::Kasir, $cashier->role);
        $this->assertTrue(Hash::check('password', $owner->password));
    }
}
