<?php

namespace Tests\Feature\Shift;

use App\Actions\Shift\OpenShift;
use App\Enums\ShiftStatus;
use App\Livewire\Cashier\Shifts as CashierShifts;
use App\Models\Shift;
use App\Models\User;
use App\Services\ShiftService;
use DomainException;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CashierShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_sees_open_shift_button_and_empty_history_when_none_exists(): void
    {
        $cashier = User::factory()->kasir()->create();

        $this->actingAs($cashier)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('Shift Kasir')
            ->assertSee('Belum Ada Shift Terbuka')
            ->assertSee('Buka Shift')
            ->assertSee('wire:loading.attr="disabled"', false)
            ->assertSee('Belum ada riwayat shift untuk akun Anda.');
    }

    public function test_cashier_can_open_shift_and_open_close_confirmation_modal(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 8, 30, 0, 'Asia/Makassar'));
        $cashier = User::factory()->kasir()->create();
        $this->actingAs($cashier);

        Livewire::test(CashierShifts::class)
            ->call('openShift')
            ->assertSee('Waktu Mulai Shift')
            ->assertSee('08:30 WITA')
            ->assertSee('Sedang Dibuka')
            ->assertSee('Tutup Shift')
            ->call('confirmCloseShift')
            ->assertDispatched('open-confirm-modal', name: 'close-shift');

        $shift = Shift::query()->forCashier($cashier)->firstOrFail();
        $this->assertTrue($shift->isOpen());
        $this->assertSame(ShiftStatus::Terbuka, $shift->status());

        Carbon::setTestNow();
    }

    public function test_cashier_cannot_open_second_shift_while_one_is_open_including_double_click(): void
    {
        $cashier = User::factory()->kasir()->create();
        $this->actingAs($cashier);

        $component = Livewire::test(CashierShifts::class)
            ->call('openShift')
            ->call('openShift');

        $component->assertSee('Anda masih memiliki shift yang sedang terbuka. Tutup shift aktif terlebih dahulu.');
        $this->assertSame(1, Shift::query()->forCashier($cashier)->count());

        $this->expectException(DomainException::class);
        app(OpenShift::class)->execute($cashier);
    }

    public function test_two_cashiers_can_each_have_one_open_shift_at_the_same_time(): void
    {
        $cashierOne = User::factory()->kasir()->create();
        $cashierTwo = User::factory()->kasir()->create();

        $shiftOne = app(OpenShift::class)->execute($cashierOne);
        $shiftTwo = app(OpenShift::class)->execute($cashierTwo);

        $this->assertTrue($shiftOne->isOpen());
        $this->assertTrue($shiftTwo->isOpen());
        $this->assertSame(2, Shift::query()->open()->count());
    }

    public function test_cashier_can_close_shift_record_history_and_double_close_is_rejected(): void
    {
        $cashier = User::factory()->kasir()->create();
        $this->actingAs($cashier);

        Carbon::setTestNow(Carbon::create(2026, 11, 27, 8, 0, 0, 'Asia/Makassar'));
        $component = Livewire::test(CashierShifts::class)->call('openShift');

        Carbon::setTestNow(Carbon::create(2026, 11, 27, 16, 15, 0, 'Asia/Makassar'));
        $component->call('closeShift')
            ->assertDispatched('close-confirm-modal')
            ->assertSee('Shift kerja berhasil ditutup pada pukul 16:15 WITA.')
            ->assertSee('08:00 WITA')
            ->assertSee('16:15 WITA')
            ->assertSee('Selesai');

        $closedShift = Shift::query()->forCashier($cashier)->firstOrFail();
        $originalClosedAt = $closedShift->closed_at?->toIso8601String();
        $this->assertNotNull($originalClosedAt);

        // Klik kedua sesudah tertutup ditolak tanpa menimpa waktu tutup asli (K13).
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 16, 20, 0, 'Asia/Makassar'));
        $component->call('closeShift')
            ->assertSee('Tidak ada shift terbuka yang dapat ditutup saat ini.');

        $this->assertSame($originalClosedAt, $closedShift->fresh()?->closed_at?->toIso8601String());

        // Sesudah tertutup, kasir boleh membuka shift baru dan kedua baris tercatat di riwayat.
        $component->call('openShift');
        $this->assertSame(2, Shift::query()->forCashier($cashier)->count());

        Carbon::setTestNow();
    }

    public function test_shift_service_centralizes_lookup_and_enforcement_for_next_session(): void
    {
        $cashier = User::factory()->kasir()->create();
        $owner = User::factory()->pemilik()->create();
        $service = app(ShiftService::class);

        $this->actingAs($cashier);
        $this->assertNull($service->activeShiftFor());

        $openShift = app(OpenShift::class)->execute($cashier);

        $this->assertTrue($openShift->is($service->activeShiftFor()));
        $this->assertTrue($openShift->is($service->requireActiveShift()));
        $this->assertNull($service->activeShiftFor($owner));

        $openShift->closed_at = now();
        $openShift->save();

        $this->expectException(DomainException::class);
        $service->requireActiveShift();
    }

    public function test_shift_model_blocks_mass_assignment_on_all_columns(): void
    {
        $shift = new Shift();
        $this->assertFalse($shift->isFillable('user_id'));
        $this->assertFalse($shift->isFillable('opened_at'));
        $this->assertFalse($shift->isFillable('closed_at'));

        $this->expectException(MassAssignmentException::class);
        $shift->fill(['user_id' => 1, 'opened_at' => now()]);
    }

    public function test_shift_history_queries_do_not_grow_between_five_and_fifty_rows(): void
    {
        $cashier = User::factory()->kasir()->create();
        Shift::factory()->count(5)->closed()->create(['user_id' => $cashier->id]);

        $this->actingAs($cashier);
        DB::enableQueryLog();
        DB::flushQueryLog();
        Livewire::test(CashierShifts::class);
        $fiveQueries = count(DB::getQueryLog());

        Shift::factory()->count(45)->closed()->create(['user_id' => $cashier->id]);
        DB::flushQueryLog();
        Livewire::test(CashierShifts::class);
        $fiftyQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertGreaterThan(0, $fiveQueries);
        $this->assertSame($fiveQueries, $fiftyQueries);
    }
}
