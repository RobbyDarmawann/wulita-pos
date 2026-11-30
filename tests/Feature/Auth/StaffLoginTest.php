<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_shown_in_indonesian(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Username atau Nomor HP')
            ->assertSee('Kata Sandi')
            ->assertSee('Pemilik & kasir masuk dengan username; pelanggan masuk dengan nomor HP.');
    }

    public function test_owner_logs_in_to_owner_area_with_new_session_id(): void
    {
        $owner = User::factory()->pemilik()->create(['username' => 'pemilik']);
        $this->get('/login');
        $oldSessionId = session()->getId();

        $this->post('/login', ['identifier' => 'pemilik', 'password' => 'password'])
            ->assertRedirect('/pemilik');

        $this->assertAuthenticatedAs($owner);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_cashier_logs_in_to_cashier_area(): void
    {
        $cashier = User::factory()->kasir()->create(['username' => 'kasir1']);

        $this->post('/login', ['identifier' => 'kasir1', 'password' => 'password'])
            ->assertRedirect('/kasir');

        $this->assertAuthenticatedAs($cashier);
    }

    public function test_wrong_password_shows_generic_message(): void
    {
        User::factory()->create(['username' => 'kasir1']);

        $this->from('/login')
            ->post('/login', ['identifier' => 'kasir1', 'password' => 'salah-total'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'identifier' => 'Username atau Nomor HP atau kata sandi salah.',
            ]);

        $this->assertGuest();
    }

    public function test_unknown_identifier_shows_the_same_generic_message(): void
    {
        $this->post('/login', ['identifier' => 'tidak-ada', 'password' => 'password'])
            ->assertSessionHasErrors([
                'identifier' => 'Username atau Nomor HP atau kata sandi salah.',
            ]);

        $this->assertGuest();
    }

    public function test_inactive_user_is_denied_with_the_same_generic_message(): void
    {
        User::factory()->inactive()->create(['username' => 'kasir-lama']);

        $this->post('/login', ['identifier' => 'kasir-lama', 'password' => 'password'])
            ->assertSessionHasErrors([
                'identifier' => 'Username atau Nomor HP atau kata sandi salah.',
            ]);

        $this->assertGuest();
    }

    public function test_sixth_attempt_within_a_minute_is_throttled_in_indonesian(): void
    {
        User::factory()->create(['username' => 'kasir1']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', ['identifier' => 'kasir1', 'password' => 'salah']);
        }

        $this->post('/login', ['identifier' => 'kasir1', 'password' => 'password'])
            ->assertSessionHasErrors('identifier');

        $this->assertStringStartsWith(
            'Terlalu banyak percobaan masuk. Coba lagi dalam',
            session('errors')->first('identifier'),
        );
        $this->assertGuest();
    }

    public function test_empty_form_shows_indonesian_validation_messages(): void
    {
        $this->post('/login', [])->assertSessionHasErrors([
            'identifier' => 'Username atau nomor HP wajib diisi.',
            'password' => 'Kata sandi wajib diisi.',
        ]);
    }

    public function test_too_long_identifier_is_rejected_in_indonesian(): void
    {
        $this->post('/login', ['identifier' => str_repeat('a', 51), 'password' => 'password'])
            ->assertSessionHasErrors([
                'identifier' => 'Username atau nomor HP paling banyak 50 karakter.',
            ]);
    }

    public function test_logout_is_post_only_and_locks_protected_pages(): void
    {
        $this->actingAs(User::factory()->pemilik()->create());

        $this->get('/logout')->assertStatus(405);
        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/pemilik')->assertRedirect('/login');
    }
}
