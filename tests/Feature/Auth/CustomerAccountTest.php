<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return array<string, string>
     */
    private function registrationPayload(array $overrides = []): array
    {
        return [
            'name' => 'Budi Santoso',
            'email' => 'Budi@Example.com',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia12345',
            ...$overrides,
        ];
    }

    public function test_register_page_renders_and_is_not_indexed(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
    }

    public function test_visitor_can_register_as_unverified_customer(): void
    {
        Notification::fake();

        $this->post('/register', $this->registrationPayload([
            'role' => 'admin',
            'email_verified_at' => now()->toDateTimeString(),
        ]))->assertRedirect('/akun');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('budi@example.com', $user->email);
        $this->assertNull($user->role);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get('/akun')->assertRedirect('/email/verify');
        $this->get('/email/verify')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/VerifyEmail')->where('email', 'budi@example.com'));
        $this->get('/admin')->assertForbidden();
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->post('/register', $this->registrationPayload([
            'name' => '',
            'email' => 'ADA@example.com',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ]))->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_registration_is_throttled_per_ip(): void
    {
        Notification::fake();

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/register', $this->registrationPayload(['email' => "orang{$i}@example.com"]));
            $this->post('/logout');
        }

        $this->post('/register', $this->registrationPayload(['email' => 'orang6@example.com']))
            ->assertSessionHasErrors(['email' => 'Terlalu banyak permintaan dari jaringan Anda. Coba lagi dalam 1 menit.']);
        $this->assertSame(5, User::count());
    }

    public function test_verification_link_activates_the_account(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect('/akun?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/akun')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page->component('Account/Dashboard'));
    }

    public function test_login_redirects_customers_to_account_and_staff_to_admin(): void
    {
        $customer = User::factory()->create();
        $editor = User::factory()->editor()->create();

        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])->assertRedirect('/akun');
        $this->get('/login')->assertRedirect('/akun');
        $this->post('/logout');

        $this->post('/login', ['email' => $editor->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->get('/register')->assertRedirect('/admin');
    }

    public function test_changing_email_requires_verification_again(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'lama@example.com']);

        $this->actingAs($user)
            ->from('/akun/profil')
            ->put('/user/profile-information', ['name' => 'Nama Baru', 'email' => 'Baru@Example.com'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/akun/profil');

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.com', $user->email);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get('/akun')->assertRedirect('/email/verify');
        $this->get('/akun/profil')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Account/Profile')
            ->where('profile.email', 'baru@example.com')
            ->where('auth.user.emailVerified', false));
    }

    public function test_same_name_and_email_keeps_verification(): void
    {
        $user = User::factory()->create(['email' => 'tetap@example.com']);

        $this->actingAs($user)
            ->put('/user/profile-information', ['name' => 'Nama Lain', 'email' => 'tetap@example.com'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_customer_password_change_is_not_written_to_staff_audit_log(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/user/password', [
                'current_password' => 'password',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/akun')->assertRedirect('/login');
        $this->get('/akun/profil')->assertRedirect('/login');
    }
}
