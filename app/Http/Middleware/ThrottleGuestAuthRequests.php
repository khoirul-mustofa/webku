<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batas permintaan per IP untuk registrasi, lupa password, dan atur ulang password.
 *
 * Fortify hanya membatasi reset per email (lewat password broker), sehingga satu IP bisa
 * mengirim email reset ke banyak alamat; registrasi tidak dibatasi sama sekali. Respons
 * berupa error validasi biasa agar tampil di form; batas ini per IP sehingga tidak
 * membocorkan email mana yang terdaftar.
 */
class ThrottleGuestAuthRequests
{
    /**
     * Batas per nama route: daftar [maksimal percobaan, jendela dalam detik].
     *
     * @var array<string, list<array{int, int}>>
     */
    public const LIMITS = [
        'password.email' => [[5, 60], [20, 3600]],
        'password.update' => [[10, 60]],
        'register.store' => [[5, 60], [20, 3600]],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();
        $limits = self::LIMITS[$routeName] ?? null;

        if ($limits === null || ! $request->isMethod('POST')) {
            return $next($request);
        }

        $keys = [];
        foreach ($limits as [$maxAttempts, $decaySeconds]) {
            $key = "guest-auth:{$routeName}:{$decaySeconds}:".$request->ip();

            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw ValidationException::withMessages([
                    'email' => trans('passwords.ip_throttled', [
                        'minutes' => max(1, (int) ceil(RateLimiter::availableIn($key) / 60)),
                    ]),
                ]);
            }

            $keys[$key] = $decaySeconds;
        }

        foreach ($keys as $key => $decaySeconds) {
            RateLimiter::hit($key, $decaySeconds);
        }

        return $next($request);
    }
}
