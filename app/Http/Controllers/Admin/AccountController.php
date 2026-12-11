<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Fortify;

/**
 * Halaman akun staf. Aksi (ganti password, aktif/nonaktif 2FA, kode pemulihan)
 * ditangani route Fortify; controller ini hanya merender halaman.
 */
class AccountController extends Controller
{
    /** Status Fortify setelah aksi yang menampilkan kode pemulihan baru. */
    private const SHOW_RECOVERY_CODES_AFTER = [
        'two-factor-authentication-confirmed',
        'recovery-codes-generated',
    ];

    public function password(): Response
    {
        return Inertia::render('Admin/Account/Password', [
            'seo' => Seo::make(title: 'Ganti password | Admin', noindex: true),
        ]);
    }

    /**
     * Pengaturan 2FA. Route ini di belakang `password.confirm`, sehingga secret,
     * QR, dan kode pemulihan hanya dikirim ke staf yang baru memasukkan password.
     */
    public function security(Request $request): Response
    {
        $user = $request->user();
        $status = $request->session()->get('status');
        $enabled = $user->hasEnabledTwoFactorAuthentication();
        $pending = ! $enabled && $user->two_factor_secret !== null;

        return Inertia::render('Admin/Account/Security', [
            'twoFactor' => [
                'enabled' => $enabled,
                'pending' => $pending,
                'required' => $user->requiresTwoFactor(),
                'confirmedAt' => $user->two_factor_confirmed_at?->timezone(config('app.display_timezone'))->translatedFormat('j F Y H:i'),
            ],
            'setup' => $pending ? [
                'qrCodeSvg' => base64_encode($user->twoFactorQrCodeSvg()),
                'secretKey' => Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
            ] : null,
            'recoveryCodes' => $enabled && in_array($status, self::SHOW_RECOVERY_CODES_AFTER, true)
                ? $user->recoveryCodes()
                : null,
            'status' => $status,
            'seo' => Seo::make(title: 'Keamanan akun | Admin', noindex: true),
        ]);
    }
}
