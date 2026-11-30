<?php

namespace Tests\Feature\Member;

use App\Actions\Shift\OpenShift;
use App\Enums\Level;
use App\Livewire\Cashier\MemberPicker;
use App\Livewire\Management\Members\Index as MembersIndex;
use App\Livewire\Staff\RegisterMember;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MemberRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_register_member_and_member_can_login(): void
    {
        $owner = User::factory()->pemilik()->create();
        $this->actingAs($owner);

        Livewire::test(RegisterMember::class)
            ->set('form.name', 'Siti Aminah')
            ->set('form.phone', ' 081234567890 ')
            ->set('form.password', 'member123')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('member-registered');

        $member = Member::query()->where('phone', '081234567890')->firstOrFail();

        $this->assertSame('Siti Aminah', $member->name);
        $this->assertSame(Level::Bronze, $member->level);
        $this->assertSame(0, $member->points_balance);
        $this->assertSame(0, $member->total_transactions);
        $this->assertMatchesRegularExpression('/^WLT-[A-Z0-9]{6}$/', $member->member_code);

        Livewire::test(MembersIndex::class)
            ->assertSee('Siti Aminah')
            ->assertSee('081234567890')
            ->assertSee($member->member_code)
            ->assertSee('Bronze');

        auth('web')->logout();

        $this->post('/member/login', [
            'phone' => '081234567890',
            'password' => 'member123',
        ])->assertRedirect('/member');

        $this->assertAuthenticatedAs($member, 'member');
    }

    public function test_cashier_can_register_member_using_same_button_and_component(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        $this->actingAs($cashier);

        $this->get('/kasir/transaksi')
            ->assertOk()
            ->assertSee('Daftarkan Member Baru');

        Livewire::test(MemberPicker::class)
            ->call('openRegisterModal')
            ->assertDispatched('open-confirm-modal', name: 'daftar-member-kasir');

        Livewire::test(RegisterMember::class, ['compact' => true])
            ->set('form.name', 'Rahmat Hidayat')
            ->set('form.phone', '085211223344')
            ->set('form.password', 'rahasia1')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('member-registered');

        $this->assertDatabaseHas('members', [
            'name' => 'Rahmat Hidayat',
            'phone' => '085211223344',
            'level' => 'bronze',
            'points_balance' => 0,
            'total_transactions' => 0,
        ]);
    }

    public function test_duplicate_phone_is_rejected_with_message_naming_existing_owner(): void
    {
        Member::factory()->create([
            'name' => 'Budi Santoso',
            'phone' => '081299998888',
        ]);

        $this->actingAs(User::factory()->kasir()->create());

        $component = Livewire::test(RegisterMember::class)
            ->set('form.name', 'Pelanggan Baru')
            ->set('form.phone', '081299998888')
            ->set('form.password', 'member123')
            ->call('save')
            ->assertHasErrors(['form.phone']);

        $errorMessage = $component->errors()->first('form.phone');
        $this->assertStringContainsString('081299998888', $errorMessage);
        $this->assertStringContainsString('Budi Santoso', $errorMessage);
        $this->assertSame(1, Member::query()->count());
    }

    public function test_registration_validates_fields_in_indonesian(): void
    {
        $this->actingAs(User::factory()->pemilik()->create());

        Livewire::test(RegisterMember::class)
            ->call('save')
            ->assertHasErrors([
                'form.name' => 'Nama member wajib diisi.',
                'form.phone' => 'Nomor HP wajib diisi.',
                'form.password' => 'Kata sandi awal wajib diisi.',
            ]);

        Livewire::test(RegisterMember::class)
            ->set('form.name', 'Ani')
            ->set('form.phone', '0812-abcd')
            ->set('form.password', '12345')
            ->call('save')
            ->assertHasErrors([
                'form.phone' => 'Nomor HP hanya boleh berisi angka tanpa spasi atau tanda hubung.',
                'form.password' => 'Kata sandi awal minimal 6 karakter.',
            ]);

        Livewire::test(RegisterMember::class)
            ->set('form.name', 'Ani')
            ->set('form.phone', '08123')
            ->set('form.password', '123456')
            ->call('save')
            ->assertHasErrors([
                'form.phone' => 'Nomor HP minimal 9 angka.',
            ]);
    }

    public function test_member_model_blocks_mass_assignment_on_protected_columns(): void
    {
        $member = new Member([
            'name' => 'Uji Mass Assignment',
            'phone' => '081277776666',
            'password' => 'member123',
            'level' => 'gold',
            'points_balance' => 9999,
            'total_transactions' => 99,
            'member_code' => 'WLT-HACKED',
        ]);

        $this->assertNull($member->getAttributes()['level'] ?? null);
        $this->assertNull($member->getAttributes()['points_balance'] ?? null);
        $this->assertNull($member->getAttributes()['total_transactions'] ?? null);
        $this->assertNull($member->getAttributes()['member_code'] ?? null);
    }

    public function test_owner_member_search_is_throttled_after_thirty_attempts(): void
    {
        $this->actingAs(User::factory()->pemilik()->create());
        $component = Livewire::test(MembersIndex::class);

        for ($i = 1; $i <= 30; $i++) {
            $component->set('searchInput', '0812')->call('applySearch')->assertHasNoErrors();
        }

        $component->set('searchInput', '0812')
            ->call('applySearch')
            ->assertHasErrors(['searchInput']);

        $this->assertStringStartsWith(
            'Terlalu banyak pencarian member. Coba lagi dalam',
            $component->errors()->first('searchInput'),
        );
    }
}
