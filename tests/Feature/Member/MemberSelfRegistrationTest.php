<?php

namespace Tests\Feature\Member;

use App\Enums\Level;
use App\Livewire\Staff\RegisterMember as StaffRegisterMember;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MemberSelfRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_and_login_pages_render_in_indonesian_with_cross_links(): void
    {
        $this->get('/member/daftar')
            ->assertOk()
            ->assertSee('Daftar Member')
            ->assertSee('Nama lengkap')
            ->assertSee('Nomor HP')
            ->assertSee('Kata sandi')
            ->assertSee('Konfirmasi kata sandi')
            ->assertSee('Sudah punya akun? Masuk')
            ->assertSee(route('login'));

        $this->get('/login')
            ->assertOk()
            ->assertSee('Belum punya akun? Daftar sebagai pelanggan')
            ->assertSee(route('member.register'));
    }

    public function test_guest_can_self_register_and_auto_login_with_session_regeneration(): void
    {
        $this->get('/member/daftar');
        $oldSessionId = session()->getId();

        $this->post('/member/daftar', [
            'name' => ' Nabila Putri ',
            'phone' => ' 081234567890 ',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'level' => 'gold',
            'points_balance' => 9999,
            'member_code' => 'WLT-HACKED',
        ])->assertRedirect('/member');

        $member = Member::query()->where('phone', '081234567890')->firstOrFail();

        $this->assertSame('Nabila Putri', $member->name);
        $this->assertSame(Level::Bronze, $member->level);
        $this->assertSame(0, $member->points_balance);
        $this->assertSame(0, $member->total_transactions);
        $this->assertMatchesRegularExpression('/^WLT-[A-Z0-9]{6}$/', $member->member_code);
        $this->assertNotSame('WLT-HACKED', $member->member_code);
        $this->assertTrue(Hash::check('rahasia123', $member->password));
        $this->assertNotSame('rahasia123', $member->getRawOriginal('password'));

        $this->assertAuthenticatedAs($member, 'member');
        $this->assertGuest('web');
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->get('/member')
            ->assertOk()
            ->assertSee('Pendaftaran berhasil.')
            ->assertSee('Nabila Putri')
            ->assertSee($member->member_code);
    }

    public function test_duplicate_phone_on_public_page_uses_generic_message_without_owner_name(): void
    {
        Member::factory()->create([
            'name' => 'Budi Santoso Pemilik Asli',
            'phone' => '081299998888',
        ]);

        $expectedMessage = 'Nomor HP sudah terdaftar. Silakan masuk, atau hubungi kasir bila ini nomor Anda.';

        $this->from('/member/daftar')
            ->post('/member/daftar', [
                'name' => 'Pelanggan Lain',
                'phone' => '081299998888',
                'password' => 'member123',
                'password_confirmation' => 'member123',
            ])
            ->assertRedirect('/member/daftar')
            ->assertSessionHasErrors(['phone' => $expectedMessage]);

        $this->from('/member/daftar')
            ->followingRedirects()
            ->post('/member/daftar', [
                'name' => 'Pelanggan Lain',
                'phone' => '081299998888',
                'password' => 'member123',
                'password_confirmation' => 'member123',
            ])
            ->assertOk()
            ->assertSee($expectedMessage)
            ->assertDontSee('Budi Santoso Pemilik Asli');

        $this->assertGuest('member');
        $this->assertSame(1, Member::query()->count());
    }

    public function test_mismatched_password_confirmation_and_invalid_fields_are_rejected_in_indonesian(): void
    {
        $this->post('/member/daftar', [])->assertSessionHasErrors([
            'name' => 'Nama member wajib diisi.',
            'phone' => 'Nomor HP wajib diisi.',
            'password' => 'Kata sandi wajib diisi.',
        ]);

        $this->post('/member/daftar', [
            'name' => 'Rina',
            'phone' => '081234567890',
            'password' => 'rahasia1',
            'password_confirmation' => 'berbeda2',
        ])->assertSessionHasErrors([
            'password' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $this->post('/member/daftar', [
            'name' => str_repeat('A', 101),
            'phone' => '0812-abcd',
            'password' => '12345',
            'password_confirmation' => '12345',
        ])->assertSessionHasErrors([
            'name' => 'Nama member paling banyak 100 karakter.',
            'phone' => 'Nomor HP hanya boleh berisi angka tanpa spasi atau tanda hubung.',
            'password' => 'Kata sandi minimal 6 karakter.',
        ]);

        $this->post('/member/daftar', [
            'name' => 'Rina',
            'phone' => '08123',
            'password' => 'rahasia1',
            'password_confirmation' => 'rahasia1',
        ])->assertSessionHasErrors([
            'phone' => 'Nomor HP minimal 9 angka.',
        ]);

        $this->assertSame(0, Member::query()->count());
    }

    public function test_sixth_self_registration_attempt_per_phone_and_ip_is_throttled_in_indonesian(): void
    {
        Member::factory()->create(['phone' => '081255556666']);

        $payload = [
            'name' => 'Percobaan Publik',
            'phone' => '081255556666',
            'password' => 'member123',
            'password_confirmation' => 'member123',
        ];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/member/daftar', $payload)->assertSessionHasErrors([
                'phone' => 'Nomor HP sudah terdaftar. Silakan masuk, atau hubungi kasir bila ini nomor Anda.',
            ]);
        }

        $this->post('/member/daftar', $payload)->assertSessionHasErrors('phone');
        $this->assertStringStartsWith(
            'Terlalu banyak percobaan pendaftaran. Coba lagi dalam',
            session('errors')->first('phone'),
        );

        $this->post('/member/daftar', [
            'name' => 'Nomor Berbeda',
            'phone' => '081277778888',
            'password' => 'member123',
            'password_confirmation' => 'member123',
        ])->assertRedirect('/member');
    }

    public function test_authenticated_member_is_redirected_and_staff_are_forbidden_from_self_register(): void
    {
        $member = Member::factory()->create();
        $this->actingAs($member, 'member');

        $this->get('/member/daftar')->assertRedirect('/member');
        $this->post('/member/daftar', [
            'name' => 'Coba Daftar Lagi',
            'phone' => '081288887777',
            'password' => 'member123',
            'password_confirmation' => 'member123',
        ])->assertRedirect('/member');
        $this->assertSame(1, Member::query()->count());

        auth('member')->logout();

        foreach ([User::factory()->pemilik()->create(), User::factory()->kasir()->create()] as $staff) {
            $this->actingAs($staff, 'web');

            $this->get('/member/daftar')->assertForbidden();
            $this->post('/member/daftar', [
                'name' => 'Staf Coba Daftar',
                'phone' => '081266665555',
                'password' => 'member123',
                'password_confirmation' => 'member123',
            ])->assertForbidden();
        }

        $this->assertSame(1, Member::query()->count());
    }

    public function test_long_member_name_renders_on_beranda_and_cashier_duplicate_still_names_owner(): void
    {
        $longName = 'Siti Nurhaliza Putri Maharani Dari Gorontalo Utara Bagian Timur Laut Sekali';

        $this->post('/member/daftar', [
            'name' => $longName,
            'phone' => '081244443333',
            'password' => 'member123',
            'password_confirmation' => 'member123',
        ])->assertRedirect('/member');

        $this->get('/member')->assertOk()->assertSee($longName);

        auth('member')->logout();
        $this->actingAs(User::factory()->kasir()->create(), 'web');

        $component = Livewire::test(StaffRegisterMember::class)
            ->set('form.name', 'Pelanggan Kasir')
            ->set('form.phone', '081244443333')
            ->set('form.password', 'member123')
            ->call('save')
            ->assertHasErrors(['form.phone']);

        $this->assertStringContainsString($longName, $component->errors()->first('form.phone'));
    }
}
