<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Staf = user yang boleh masuk panel admin (admin atau editor). */
    public function isStaff(): bool
    {
        return $this->role !== null;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    /** Halaman awal setelah login: panel admin untuk staf, halaman akun untuk pelanggan. */
    public function homeUrl(): string
    {
        return $this->isStaff() ? route('admin.dashboard') : route('account.dashboard');
    }

    /** Admin wajib memakai 2FA (RTD-033). Di production tidak bisa dimatikan lewat config. */
    public function requiresTwoFactor(): bool
    {
        return $this->isAdmin()
            && (config('auth.require_admin_two_factor') || app()->isProduction());
    }

    /** Wajib 2FA tetapi belum mengaktifkan dan mengonfirmasinya. */
    public function mustSetUpTwoFactor(): bool
    {
        return $this->requiresTwoFactor() && ! $this->hasEnabledTwoFactorAuthentication();
    }
}
