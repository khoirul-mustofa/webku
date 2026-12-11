<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function currentCode(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
    }

    /** Lewati layar konfirmasi password (middleware `password.confirm`). */
    private function withConfirmedPassword(): static
    {
        return $this->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_login_with_two_factor_enabled_requires_challenge(): void
    {
        $user = User::factory()->admin()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/two-factor-challenge');

        $this->assertGuest();

        $this->get('/two-factor-challenge')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page->component('Auth/TwoFactorChallenge'));
    }

    public function test_valid_authenticator_code_completes_login(): void
    {
        $user = User::factory()->admin()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->post('/two-factor-challenge', ['code' => $this->currentCode($user)])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_authenticator_code_is_rejected(): void
    {
        $user = User::factory()->admin()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->post('/two-factor-challenge', ['code' => '000000'])
            ->assertRedirect('/two-factor-challenge')
            ->assertSessionHasErrors(['code' => 'Kode autentikasi dua faktor tidak valid.']);

        $this->assertGuest();
    }

    public function test_recovery_code_logs_in_once(): void
    {
        $user = User::factory()->admin()->create();
        $recoveryCode = $user->recoveryCodes()[0];

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => $recoveryCode])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($recoveryCode, $user->fresh()->recoveryCodes());
    }

    public function test_challenge_is_throttled_after_five_attempts(): void
    {
        $this->freezeSecond();
        $user = User::factory()->admin()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/two-factor-challenge', ['code' => '000000']);
        }

        $this->from('/two-factor-challenge')
            ->post('/two-factor-challenge', ['code' => $this->currentCode($user)])
            ->assertRedirect('/two-factor-challenge')
            ->assertSessionHasErrors(['code' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 60 detik.']);

        $this->assertGuest();
    }

    public function test_admin_without_two_factor_is_sent_to_security_page(): void
    {
        $admin = User::factory()->admin()->withoutTwoFactor()->create();

        $this->actingAs($admin)
            ->get('/admin/articles')
            ->assertRedirect('/admin/akun/keamanan');

        $this->actingAs($admin)
            ->withConfirmedPassword()
            ->get('/admin/akun/keamanan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Account/Security')
                ->where('twoFactor.enabled', false)
                ->where('twoFactor.required', true));
    }

    public function test_editor_without_two_factor_is_not_forced(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin/articles')
            ->assertOk();
    }

    public function test_requirement_can_be_disabled_outside_production_only(): void
    {
        config(['auth.require_admin_two_factor' => false]);
        $admin = User::factory()->admin()->withoutTwoFactor()->create();

        $this->assertFalse($admin->mustSetUpTwoFactor());

        $this->app['env'] = 'production';

        $this->assertTrue($admin->mustSetUpTwoFactor());
    }

    public function test_security_page_requires_password_confirmation(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin/akun/keamanan')
            ->assertRedirect('/user/confirm-password');
    }

    public function test_staff_can_enable_and_confirm_two_factor(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)
            ->withConfirmedPassword()
            ->from('/admin/akun/keamanan')
            ->post('/user/two-factor-authentication')
            ->assertRedirect('/admin/akun/keamanan');

        $editor->refresh();
        $this->assertFalse($editor->hasEnabledTwoFactorAuthentication());

        $this->get('/admin/akun/keamanan')
            ->assertInertia(fn (Assert $page) => $page
                ->where('twoFactor.pending', true)
                ->has('setup.qrCodeSvg')
                ->where('setup.secretKey', Fortify::currentEncrypter()->decrypt($editor->two_factor_secret)));

        $this->from('/admin/akun/keamanan')
            ->post('/user/confirmed-two-factor-authentication', ['code' => $this->currentCode($editor)])
            ->assertRedirect('/admin/akun/keamanan');

        $this->assertTrue($editor->fresh()->hasEnabledTwoFactorAuthentication());

        // Kode pemulihan hanya dikirim sekali, tepat setelah konfirmasi.
        $this->get('/admin/akun/keamanan')
            ->assertInertia(fn (Assert $page) => $page
                ->where('twoFactor.enabled', true)
                ->where('setup', null)
                ->has('recoveryCodes', 8));

        $this->get('/admin/akun/keamanan')
            ->assertInertia(fn (Assert $page) => $page->where('recoveryCodes', null));
    }

    public function test_confirmation_with_wrong_code_keeps_two_factor_disabled(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)
            ->withConfirmedPassword()
            ->post('/user/two-factor-authentication');

        $this->from('/admin/akun/keamanan')
            ->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])
            ->assertRedirect('/admin/akun/keamanan')
            ->assertSessionHasErrors(['code' => 'Kode autentikasi dua faktor tidak valid.'], null, 'confirmTwoFactorAuthentication');

        $this->assertFalse($editor->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_two_factor_settings_require_password_confirmation(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->post('/user/two-factor-authentication')
            ->assertRedirect('/user/confirm-password');
    }
}
