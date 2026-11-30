<?php

namespace Tests\Feature\Member;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_member_login_url_redirects_to_unified_login_and_post_is_removed(): void
    {
        $this->get('/member/login')->assertRedirect('/login');
        $this->post('/member/login', ['identifier' => '081234567890', 'password' => 'member123'])
            ->assertStatus(405);
    }

    public function test_member_can_login_with_phone_at_unified_login_and_session_id_is_regenerated(): void
    {
        $member = Member::factory()->create([
            'phone' => '081234567890',
            'password' => 'member123',
        ]);

        $this->get('/login');
        $oldSessionId = session()->getId();

        $this->post('/login', [
            'identifier' => ' 081234567890 ',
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

        $expected = 'Username atau Nomor HP atau kata sandi salah.';

        $this->from('/login')
            ->post('/login', ['identifier' => '081234567890', 'password' => 'salah-total'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['identifier' => $expected]);

        $this->post('/login', ['identifier' => '089999999999', 'password' => 'member123'])
            ->assertSessionHasErrors(['identifier' => $expected]);

        $this->assertGuest('member');
    }

    public function test_sixth_member_login_attempt_within_a_minute_is_throttled_in_indonesian(): void
    {
        Member::factory()->create([
            'phone' => '081234567890',
            'password' => 'member123',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', ['identifier' => '081234567890', 'password' => 'salah']);
        }

        $this->post('/login', ['identifier' => '081234567890', 'password' => 'member123'])
            ->assertSessionHasErrors('identifier');

        $this->assertStringStartsWith(
            'Terlalu banyak percobaan masuk. Coba lagi dalam',
            session('errors')->first('identifier'),
        );
        $this->assertGuest('member');
    }

    public function test_member_logout_is_post_only_redirects_to_login_and_locks_member_area(): void
    {
        $member = Member::factory()->create();
        $this->actingAs($member, 'member');

        $this->get('/member/logout')->assertStatus(405);
        $this->post('/member/logout')->assertRedirect('/login');

        $this->assertGuest('member');
        $this->get('/member')->assertRedirect('/login');
    }

    public function test_authenticated_member_opening_root_or_login_is_sent_to_beranda(): void
    {
        $member = Member::factory()->create();
        $this->actingAs($member, 'member');

        $this->get('/')->assertRedirect('/member');
        $this->get('/login')->assertRedirect('/member');
    }
}
