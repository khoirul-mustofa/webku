<?php

use App\Http\Middleware\EnsureAdminHasTwoFactor;
use App\Http\Middleware\EnsureMcpContentToken;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoIndex;
use App\Support\Seo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Cookie preferensi sidebar ditulis JS, jadi tidak boleh dienkripsi.
        $middleware->encryptCookies(except: [HandleInertiaRequests::SIDEBAR_COOKIE]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'noindex' => NoIndex::class,
            'admin.2fa' => EnsureAdminHasTwoFactor::class,
            'mcp.content' => EnsureMcpContentToken::class,
        ]);

        // Tamu yang membuka halaman admin diarahkan ke halaman login Fortify.
        $middleware->redirectGuestsTo(fn () => route('login'));
        // User yang sudah login dan membuka halaman tamu (login, daftar) diarahkan ke halaman awalnya.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->homeUrl());
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // API dipanggil server aplikasi pembeli yang tidak selalu mengirim `Accept: application/json`.
        // Klien MCP (ADR 0008) juga selalu dijawab JSON, termasuk 401 tanpa redirect ke login.
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*', 'mcp/*') || $request->expectsJson());

        // Throttle login/2FA tampil sebagai error di form, bukan halaman 429 mentah.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $fields = match ($request->route()?->getName()) {
                'login.store' => ['email'],
                'two-factor.login.store' => ['code', 'recovery_code'],
                default => null,
            };

            if ($request->is('api/*')) {
                return response()->json([
                    'message' => sprintf('Terlalu banyak permintaan ke server lisensi. Coba lagi dalam %d detik.', (int) ($e->getHeaders()['Retry-After'] ?? 60)),
                ], 429, $e->getHeaders());
            }

            if ($fields === null || $request->expectsJson()) {
                return null;
            }

            $message = trans('auth.throttle', ['seconds' => (int) ($e->getHeaders()['Retry-After'] ?? 60)]);

            return back()->withErrors(array_fill_keys($fields, $message));
        });

        // Halaman error publik dirender lewat Inertia (Vue). 5xx tetap memakai
        // halaman debug Laravel saat APP_DEBUG=true.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            $handled = $status === 404 || $status === 403
                || (! config('app.debug') && in_array($status, [500, 503], true));

            if (! $handled || $request->expectsJson() || $request->is('api/*', 'mcp/*')) {
                return $response;
            }

            return Inertia::render('Error', [
                'status' => $status,
                'seo' => Seo::make(title: $status === 404 ? 'Halaman tidak ditemukan' : 'Terjadi kesalahan', noindex: true),
            ])->toResponse($request)->setStatusCode($status);
        });
    })->create();
