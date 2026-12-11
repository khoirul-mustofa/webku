<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_login_page_renders_and_is_not_indexed(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_staff_can_log_in_and_is_redirected_to_admin(): void
    {
        $user = User::factory()->editor()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->admin()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'salah-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $this->freezeSecond();
        $user = User::factory()->admin()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah-password']);
        }

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 60 detik.']);

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }

    public function test_reset_link_is_sent_to_registered_email(): void
    {
        Notification::fake();
        $user = User::factory()->admin()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status', trans(Password::RESET_LINK_SENT));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_response_as_registered_email(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'tidak-ada@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', trans(Password::RESET_LINK_SENT));

        Notification::assertNothingSent();
    }

    public function test_forgot_password_is_throttled_per_ip_across_emails(): void
    {
        Notification::fake();
        $user = User::factory()->admin()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/forgot-password', ['email' => "orang{$i}@example.com"])->assertSessionHasNoErrors();
        }

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors(['email' => 'Terlalu banyak permintaan dari jaringan Anda. Coba lagi dalam 1 menit.']);
        Notification::assertNothingSent();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors();
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_has_an_hourly_cap_per_ip(): void
    {
        for ($minute = 0; $minute < 4; $minute++) {
            for ($i = 1; $i <= 5; $i++) {
                $this->post('/forgot-password', ['email' => "orang{$minute}{$i}@example.com"])->assertSessionHasNoErrors();
            }
            $this->travel(61)->seconds();
        }

        $this->post('/forgot-password', ['email' => 'lagi@example.com'])->assertSessionHasErrors('email');
    }

    public function test_reset_password_submissions_are_throttled_per_ip(): void
    {
        $payload = ['token' => 'token-palsu', 'email' => 'siapa@example.com', 'password' => 'passwordbaru123', 'password_confirmation' => 'passwordbaru123'];

        for ($i = 1; $i <= 10; $i++) {
            $this->post('/reset-password', $payload)->assertSessionHasErrors(['email' => trans(Password::INVALID_USER)]);
        }

        $this->post('/reset-password', $payload)
            ->assertSessionHasErrors(['email' => 'Terlalu banyak permintaan dari jaringan Anda. Coba lagi dalam 1 menit.']);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->admin()->create();
        $token = Password::createToken($user);

        $this->get('/reset-password/'.$token.'?email='.urlencode($user->email))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('token', $token)
                ->where('email', $user->email));

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('passwordbaru123', $user->fresh()->password));
    }

    public function test_staff_can_change_password(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->from('/admin/akun/password')
            ->put('/user/password', [
                'current_password' => 'password',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('passwordbaru123', $user->fresh()->password));
    }

    public function test_change_password_requires_correct_current_password(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->from('/admin/akun/password')
            ->put('/user/password', [
                'current_password' => 'salah-password',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertSessionHasErrors(['current_password' => 'Password saat ini salah.']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
