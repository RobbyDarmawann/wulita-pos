<?php

namespace Tests\Feature\Member;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_login_page_is_rendered_in_indonesian(): void
    {
        $this->get('/member/login')
            ->assertOk()
            ->assertSee('Masuk Member')
            ->assertSee('Nomor HP')
            ->assertSee('Kata sandi');
    }

    public function test_member_can_login_with_phone_and_session_id_is_regenerated(): void
    {
        $member = Member::factory()->create([
            'phone' => '081234567890',
            'password' => 'member123',
        ]);

        $this->get('/member/login');
        $oldSessionId = session()->getId();

        $this->post('/member/login', [
            'phone' => ' 081234567890 ',
            'password' => 'member123',
        ])->assertRedirect('/member');

        $this->assertAuthenticatedAs($member, 'member');
        $this->assertGuest('web');
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_wrong_password_and_unknown_phone_show_same_generic_message(): void
    {
        Member::factory()->create([
            'phone' => '081234567890',
            'password' => 'member123',
        ]);

        $this->from('/member/login')
            ->post('/member/login', ['phone' => '081234567890', 'password' => 'salah-total'])
            ->assertRedirect('/member/login')
            ->assertSessionHasErrors(['phone' => 'Nomor HP atau kata sandi salah.']);

        $this->post('/member/login', ['phone' => '089999999999', 'password' => 'member123'])
            ->assertSessionHasErrors(['phone' => 'Nomor HP atau kata sandi salah.']);

        $this->assertGuest('member');
    }

    public function test_sixth_login_attempt_within_a_minute_is_throttled_in_indonesian(): void
    {
        Member::factory()->create([
            'phone' => '081234567890',
            'password' => 'member123',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/member/login', ['phone' => '081234567890', 'password' => 'salah']);
        }

        $this->post('/member/login', ['phone' => '081234567890', 'password' => 'member123'])
            ->assertSessionHasErrors('phone');

        $this->assertStringStartsWith(
            'Terlalu banyak percobaan masuk. Coba lagi dalam',
            session('errors')->first('phone'),
        );
        $this->assertGuest('member');
    }

    public function test_member_login_validates_empty_and_too_long_inputs_in_indonesian(): void
    {
        $this->post('/member/login', [])->assertSessionHasErrors([
            'phone' => 'Nomor HP wajib diisi.',
            'password' => 'Kata sandi wajib diisi.',
        ]);

        $this->post('/member/login', ['phone' => str_repeat('8', 21), 'password' => 'member123'])
            ->assertSessionHasErrors(['phone' => 'Nomor HP paling banyak 20 karakter.']);
    }

    public function test_member_logout_is_post_only_and_locks_member_area(): void
    {
        $member = Member::factory()->create();
        $this->actingAs($member, 'member');

        $this->get('/member/logout')->assertStatus(405);
        $this->post('/member/logout')->assertRedirect('/member/login');

        $this->assertGuest('member');
        $this->get('/member')->assertRedirect('/member/login');
    }

    public function test_authenticated_member_opening_root_or_member_login_is_sent_to_beranda(): void
    {
        $member = Member::factory()->create();
        $this->actingAs($member, 'member');

        $this->get('/')->assertRedirect('/member');
        $this->get('/member/login')->assertRedirect('/member');
    }
}
