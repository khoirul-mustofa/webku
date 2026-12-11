<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public const SIDEBAR_COOKIE = 'admin_sidebar';

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Panel admin tidak butuh SEO; tanpa SSR beban server SSR lebih ringan.
     *
     * @var array<int, string>
     */
    protected $withoutSsr = ['admin', 'admin/*'];

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'currentYear' => now()->year,
            // Hanya field yang dibutuhkan UI; jangan kirim model User utuh ke browser.
            'auth' => fn (): array => [
                'user' => $request->user() ? [
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role?->value,
                    'isStaff' => $request->user()->isStaff(),
                    'isAdmin' => $request->user()->isAdmin(),
                    'emailVerified' => $request->user()->hasVerifiedEmail(),
                ] : null,
            ],
            // Preferensi UI admin dari cookie (tidak dienkripsi, ditulis oleh JS); hanya memengaruhi tampilan.
            'adminSidebarCollapsed' => fn (): bool => $request->cookie(self::SIDEBAR_COOKIE) === 'collapsed',
            'flash' => fn (): array => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
