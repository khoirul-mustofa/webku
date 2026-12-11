<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin tanpa 2FA terkonfirmasi hanya boleh membuka halaman keamanan akun
 * (dan ganti password) sampai 2FA diaktifkan. Lihat RTD-033.
 */
class EnsureAdminHasTwoFactor
{
    /** Route admin yang tetap bisa diakses sebelum 2FA aktif. */
    private const ALLOWED_ROUTES = [
        'admin.account.security',
        'admin.account.password',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->mustSetUpTwoFactor() && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            // Pesan peringatan dirender halaman keamanan dari state user (bukan flash),
            // karena flash bisa habis dipakai redirect `password.confirm`.
            return redirect()->route('admin.account.security');
        }

        return $next($request);
    }
}
