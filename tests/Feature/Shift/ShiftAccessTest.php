<?php

namespace Tests\Feature\Shift;

use App\Livewire\Cashier\Shifts as CashierShifts;
use App\Models\Member;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class ShiftAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_shift_page_to_login(): void
    {
        $this->get('/kasir')->assertRedirect('/login');
    }

    public function test_owner_is_forbidden_from_shift_page_and_livewire_actions(): void
    {
        $owner = User::factory()->pemilik()->create();

        $this->actingAs($owner)->get('/kasir')->assertForbidden();

        $this->actingAs($owner);
        Livewire::test(CashierShifts::class)->assertForbidden();
    }

    public function test_member_is_forbidden_from_shift_page_and_livewire_actions(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member, 'member')->get('/kasir')->assertForbidden();

        $this->actingAs($member, 'member');
        Livewire::test(CashierShifts::class)->assertForbidden();
    }

    public function test_inactive_cashier_is_forbidden_from_shift_page_and_livewire_actions(): void
    {
        $inactiveCashier = User::factory()->kasir()->inactive()->create();

        $this->actingAs($inactiveCashier)->get('/kasir')->assertForbidden();

        $this->actingAs($inactiveCashier);
        Livewire::test(CashierShifts::class)->assertForbidden();
    }

    public function test_cashier_only_sees_own_shifts_and_cannot_close_another_cashiers_shift(): void
    {
        $cashierOne = User::factory()->kasir()->create();
        $cashierTwo = User::factory()->kasir()->create();

        Shift::factory()->closed()->create([
            'user_id' => $cashierOne->id,
            'opened_at' => Carbon::create(2026, 11, 20, 8, 15, 0, 'Asia/Makassar'),
            'closed_at' => Carbon::create(2026, 11, 20, 16, 0, 0, 'Asia/Makassar'),
        ]);

        $otherShift = Shift::factory()->create([
            'user_id' => $cashierTwo->id,
            'opened_at' => Carbon::create(2026, 11, 25, 14, 45, 0, 'Asia/Makassar'),
            'closed_at' => null,
        ]);

        $this->assertFalse(Gate::forUser($cashierOne)->allows('close', $otherShift));

        $this->actingAs($cashierOne)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('20 November 2026')
            ->assertDontSee('25 November 2026');

        $this->actingAs($cashierOne);
        Livewire::test(CashierShifts::class)->call('closeShift');

        $this->assertTrue($otherShift->fresh()?->isOpen() ?? false);
    }
}
