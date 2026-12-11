<?php

use App\Http\Middleware\EnsureAdminHasTwoFactor;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoIndex;
use App\Support\Seo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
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
        ]);

        // Tamu yang membuka halaman admin diarahkan ke halaman login Fortify.
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Halaman error publik dirender lewat Inertia (Vue). 5xx tetap memakai
        // halaman debug Laravel saat APP_DEBUG=true.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            $handled = $status === 404 || $status === 403
                || (! config('app.debug') && in_array($status, [500, 503], true));

            if (! $handled || $request->expectsJson()) {
                return $response;
            }

            return Inertia::render('Error', [
                'status' => $status,
                'seo' => Seo::make(title: $status === 404 ? 'Halaman tidak ditemukan' : 'Terjadi kesalahan', noindex: true),
            ])->toResponse($request)->setStatusCode($status);
        });
    })->create();
