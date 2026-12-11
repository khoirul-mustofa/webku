<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\PasswordResetLinkFailedResponse;
use App\Support\Seo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkFailedResponse::class);
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponse::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(fn (Request $request): Response => Inertia::render('Auth/Login', [
            'status' => $request->session()->get('status'),
            'seo' => Seo::make(title: 'Masuk', noindex: true),
        ]));

        Fortify::registerView(fn (): Response => Inertia::render('Auth/Register', [
            'seo' => Seo::make(title: 'Daftar', noindex: true),
        ]));

        Fortify::verifyEmailView(fn (Request $request): Response => Inertia::render('Auth/VerifyEmail', [
            'email' => $request->user()->email,
            'status' => $request->session()->get('status'),
            'seo' => Seo::make(title: 'Verifikasi email', noindex: true),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request): Response => Inertia::render('Auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
            'seo' => Seo::make(title: 'Lupa password', noindex: true),
        ]));

        Fortify::resetPasswordView(fn (Request $request): Response => Inertia::render('Auth/ResetPassword', [
            'token' => $request->route('token'),
            'email' => (string) $request->query('email', ''),
            'seo' => Seo::make(title: 'Atur ulang password', noindex: true),
        ]));

        Fortify::confirmPasswordView(fn (): Response => Inertia::render('Auth/ConfirmPassword', [
            'seo' => Seo::make(title: 'Konfirmasi password', noindex: true),
        ]));

        Fortify::twoFactorChallengeView(fn (): Response => Inertia::render('Auth/TwoFactorChallenge', [
            'seo' => Seo::make(title: 'Verifikasi dua faktor', noindex: true),
        ]));

        RateLimiter::for('two-factor', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });
    }
}
