<?php

declare(strict_types=1);

namespace Tests\Feature\Staff;

use App\Actions\Staff\SetCashierActiveStatus;
use App\Enums\Role;
use App\Livewire\Management\Cashiers\Index as CashiersIndex;
use App\Models\Member;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CashierAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_lists_only_cashier_accounts_and_hides_owner_accounts(): void
    {
        $owner = User::factory()->pemilik()->create(['name' => 'Pemilik Utama', 'username' => 'pemilik']);
        User::factory()->pemilik()->create(['name' => 'Pemilik Kedua', 'username' => 'pemilik2']);
        $openShiftCashier = User::factory()->kasir()->create(['name' => 'Siti Kasir', 'username' => 'kasir1']);
        User::factory()->kasir()->inactive()->create(['name' => 'Budi Kasir', 'username' => 'kasir2']);
        Shift::factory()->create(['user_id' => $openShiftCashier->id]);

        $this->actingAs($owner, 'web')
            ->get('/pemilik/akun-kasir')
            ->assertOk()
            ->assertSee('Akun Kasir')
            ->assertSee('Siti Kasir')
            ->assertSee('Sedang membuka shift')
            ->assertSee('Budi Kasir')
            ->assertSee('Aktif')
            ->assertSee('Nonaktif')
            ->assertDontSee('Pemilik Kedua')
            ->assertDontSee('pemilik2');
    }

    public function test_owner_creates_new_cashier_with_hashed_credentials_who_can_immediately_login(): void
    {
        $owner = User::factory()->pemilik()->create(['username' => 'pemilik']);
        $chosenSecret = 'sandikasir99';

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('openCreateForm')
            ->assertSet('showCreateForm', true)
            ->set('form.name', '  Rina Kasir  ')
            ->set('form.username', '  KASIR.RINA  ')
            ->set('form.password', $chosenSecret)
            ->set('form.password_confirmation', $chosenSecret)
            ->call('createCashier')
            ->assertHasNoErrors()
            ->assertSet('showCreateForm', false)
            ->assertSee('berhasil ditambahkan dan siap digunakan untuk masuk.');

        $created = User::query()->where('username', 'kasir.rina')->firstOrFail();
        $this->assertSame('Rina Kasir', $created->name);
        $this->assertSame(Role::Kasir, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertNotSame($chosenSecret, $created->getRawOriginal('password'));
        $this->assertTrue(Hash::check($chosenSecret, $created->password));

        auth()->guard('web')->logout();

        $this->post('/login', ['identifier' => 'kasir.rina', 'password' => $chosenSecret])
            ->assertRedirect('/kasir');
        $this->assertAuthenticatedAs($created, 'web');
    }

    public function test_create_cashier_rejects_duplicate_username_including_owner_and_invalid_inputs(): void
    {
        $owner = User::factory()->pemilik()->create(['username' => 'pemilik']);
        User::factory()->kasir()->create(['username' => 'kasir1']);

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('openCreateForm')
            ->set('form.name', 'A')
            ->set('form.username', 'KASIR1')
            ->set('form.password', '12345')
            ->set('form.password_confirmation', '99999')
            ->call('createCashier')
            ->assertHasErrors([
                'form.name' => ['Nama kasir minimal 2 karakter.'],
                'form.username' => ['Username sudah dipakai oleh akun staf lain.'],
                'form.password' => ['Kata sandi minimal 8 karakter.', 'Konfirmasi kata sandi tidak sama.'],
            ]);

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('openCreateForm')
            ->set('form.name', 'Kasir Baru')
            ->set('form.username', 'PEMILIK')
            ->set('form.password', 'sandibaru88')
            ->set('form.password_confirmation', 'sandibaru88')
            ->call('createCashier')
            ->assertHasErrors(['form.username' => ['Username sudah dipakai oleh akun staf lain.']]);

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('openCreateForm')
            ->set('form.name', 'Kasir Angka')
            ->set('form.username', '081200000001')
            ->set('form.password', 'sandibaru88')
            ->set('form.password_confirmation', 'sandibaru88')
            ->call('createCashier')
            ->assertHasErrors([
                'form.username' => [
                    'Username harus diawali huruf dan hanya boleh berisi huruf kecil, angka, titik, '
                        . 'garis bawah, atau tanda hubung.',
                ],
            ]);
    }

    public function test_owner_deactivates_and_reactivates_cashier_preserving_shift_and_transaction_history(): void
    {
        $owner = User::factory()->pemilik()->create(['username' => 'pemilik']);
        $chosenSecret = 'sandikasir77';
        $cashier = User::factory()->kasir()->create([
            'name' => 'Dewi Kasir',
            'username' => 'kasirdewi',
            'password' => $chosenSecret,
        ]);
        $closedShift = Shift::factory()->closed()->create(['user_id' => $cashier->id]);
        $transaction = Transaction::factory()->create(['user_id' => $cashier->id, 'shift_id' => $closedShift->id]);

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('confirmDeactivate', $cashier->id)
            ->assertDispatched('open-confirm-modal', name: 'deactivate-cashier')
            ->call('deactivateCashier')
            ->assertSee('Akun kasir "Dewi Kasir" (kasirdewi) berhasil dinonaktifkan.');

        $this->assertFalse($cashier->fresh()->is_active);
        $this->assertDatabaseHas('users', ['id' => $cashier->id]);
        $this->assertDatabaseHas('shifts', ['id' => $closedShift->id, 'user_id' => $cashier->id]);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'user_id' => $cashier->id]);

        auth()->guard('web')->logout();

        $this->post('/login', ['identifier' => 'kasirdewi', 'password' => $chosenSecret])
            ->assertSessionHasErrors(['identifier' => 'Username atau Nomor HP atau kata sandi salah.']);
        $this->assertGuest('web');

        $this->actingAs($cashier->fresh(), 'web')->get('/kasir')->assertForbidden();
        auth()->guard('web')->logout();

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('activateCashier', $cashier->id)
            ->assertSee('Akun kasir "Dewi Kasir" (kasirdewi) berhasil diaktifkan kembali.');

        $this->assertTrue($cashier->fresh()->is_active);
        auth()->guard('web')->logout();

        $this->post('/login', ['identifier' => 'kasirdewi', 'password' => $chosenSecret])
            ->assertRedirect('/kasir');
        $this->assertAuthenticatedAs($cashier->fresh(), 'web');
    }

    public function test_deactivating_cashier_with_open_shift_is_rejected_without_changing_status(): void
    {
        $owner = User::factory()->pemilik()->create(['username' => 'pemilik']);
        $cashier = User::factory()->kasir()->create(['name' => 'Andi Kasir', 'username' => 'kasirandi']);
        $openShift = Shift::factory()->create(['user_id' => $cashier->id]);

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('confirmDeactivate', $cashier->id)
            ->call('deactivateCashier')
            ->assertSee(
                'Akun kasir "Andi Kasir" sedang memiliki shift terbuka. '
                . 'Tutup shift terlebih dahulu sebelum menonaktifkan akun.',
            );

        $this->assertTrue($cashier->fresh()->is_active);

        $openShift->forceFill(['closed_at' => now()])->save();

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('confirmDeactivate', $cashier->id)
            ->call('deactivateCashier')
            ->assertSee('Akun kasir "Andi Kasir" (kasirandi) berhasil dinonaktifkan.');

        $this->assertFalse($cashier->fresh()->is_active);
    }

    public function test_owner_is_forbidden_from_toggling_own_account_or_another_owner_account(): void
    {
        $owner = User::factory()->pemilik()->create(['username' => 'pemilik1']);
        $secondOwner = User::factory()->pemilik()->create(['username' => 'pemilik2']);
        $inactiveOwner = User::factory()->pemilik()->inactive()->create(['username' => 'pemilik3']);

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('confirmDeactivate', $owner->id)
            ->assertForbidden();

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('confirmDeactivate', $secondOwner->id)
            ->assertForbidden();

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->call('activateCashier', $inactiveOwner->id)
            ->assertForbidden();

        $this->expectException(DomainException::class);
        app(SetCashierActiveStatus::class)->execute($secondOwner, false, $owner);
    }

    public function test_non_owners_and_inactive_owner_are_denied_page_and_all_livewire_actions(): void
    {
        $cashier = User::factory()->kasir()->create();
        $inactiveOwner = User::factory()->pemilik()->inactive()->create();
        $member = Member::factory()->create();

        $this->get('/pemilik/akun-kasir')->assertRedirect('/login');
        Livewire::test(CashiersIndex::class)->assertForbidden();

        $this->actingAs($cashier, 'web')->get('/pemilik/akun-kasir')->assertForbidden();
        Livewire::actingAs($cashier, 'web')->test(CashiersIndex::class)->assertForbidden();
        auth()->guard('web')->logout();

        $this->actingAs($inactiveOwner, 'web')->get('/pemilik/akun-kasir')->assertForbidden();
        Livewire::actingAs($inactiveOwner, 'web')->test(CashiersIndex::class)->assertForbidden();
        auth()->guard('web')->logout();

        $this->actingAs($member, 'member')->get('/pemilik/akun-kasir')->assertForbidden();
        Livewire::actingAs($member, 'member')->test(CashiersIndex::class)->assertForbidden();
        auth()->guard('member')->logout();

        $actions = [
            ['openCreateForm'],
            ['cancelCreate'],
            ['createCashier'],
            ['confirmDeactivate', $cashier->id],
            ['deactivateCashier'],
            ['activateCashier', $cashier->id],
        ];

        foreach ($actions as $invocation) {
            $activeOwner = User::factory()->pemilik()->create();
            $component = Livewire::actingAs($activeOwner, 'web')->test(CashiersIndex::class)->assertOk();

            $activeOwner->forceFill(['is_active' => false])->save();
            $activeOwner->refresh();

            $component->call(...$invocation)->assertForbidden();
            auth()->guard('web')->logout();
        }
    }

    public function test_idempotent_double_submit_and_invalid_target_id_are_handled_safely(): void
    {
        $owner = User::factory()->pemilik()->create(['username' => 'pemilik']);
        $longName = 'Siti Nurhaliza Putri Gorontalo Wulita Handmade Cabang Utama';
        $cashier = User::factory()->kasir()->create([
            'name' => $longName,
            'username' => 'kasir.cabang.gorontalo.utama.01',
        ]);

        Livewire::actingAs($owner, 'web')
            ->test(CashiersIndex::class)
            ->assertSee($longName)
            ->call('confirmDeactivate', 999999)
            ->assertHasErrors(['targetId' => ['Akun kasir yang dipilih tidak ditemukan.']]);

        $statusAction = app(SetCashierActiveStatus::class);
        $statusAction->execute($cashier, false, $owner);
        $statusAction->execute($cashier, false, $owner);
        $this->assertFalse($cashier->fresh()->is_active);
    }

    public function test_cashier_list_uses_pagination_and_constant_query_count_for_5_vs_50_rows(): void
    {
        $owner = User::factory()->pemilik()->create(['username' => 'pemilik']);
        $firstBatch = User::factory()->kasir()->count(5)->create();
        Shift::factory()->create(['user_id' => $firstBatch->first()->id]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($owner, 'web')->get('/pemilik/akun-kasir')->assertOk();
        $fiveQueries = count(DB::getQueryLog());

        User::factory()->kasir()->count(45)->create();

        DB::flushQueryLog();
        $this->actingAs($owner, 'web')
            ->get('/pemilik/akun-kasir')
            ->assertOk()
            ->assertSee('Berikutnya');
        $fiftyQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertGreaterThan(0, $fiveQueries);
        $this->assertSame($fiveQueries, $fiftyQueries);
    }
}
