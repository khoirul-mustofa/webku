<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductRelease;
use App\Services\Licenses\LicenseRenewer;
use App\Services\Licenses\LicenseUpgrader;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman akun pelanggan (RTD-042). Aksi ubah profil dan password ditangani route
 * Fortify; controller ini hanya merender halaman.
 */
class AccountController extends Controller
{
    public function dashboard(Request $request, LicenseUpgrader $upgrader, LicenseRenewer $renewer): Response
    {
        $orders = $request->user()->orders()->with('product:id,slug,status')->latest('id')->limit(20)->get();
        $licenses = $request->user()->licenses()->with(['order:id,reference', 'activeActivations', ...self::releaseRelations()])->latest('id')->limit(50)->get();
        $upgrades = $upgrader->quotes($licenses);
        $renewals = $renewer->quotes($licenses);

        return Inertia::render('Account/Dashboard', [
            'licenses' => $licenses->map(fn (License $license) => self::presentLicense($license, $upgrades[$license->id] ?? null, $renewals[$license->id] ?? null)),
            'orders' => $orders->map(fn (Order $order) => OrderController::present($order)),
            'seo' => Seo::make(title: 'Akun saya', noindex: true),
        ]);
    }

    public function profile(Request $request): Response
    {
        return Inertia::render('Account/Profile', [
            'profile' => [
                'name' => $request->user()->name,
                'email' => $request->user()->email,
            ],
            'status' => $request->session()->get('status'),
            'seo' => Seo::make(title: 'Profil & password', noindex: true),
        ]);
    }

    /**
     * Data lisensi untuk pemiliknya. Kunci lisensi yang dicabut tidak ditampilkan lagi.
     *
     * @param  array{product: Product, amount: int}|null  $upgrade  penawaran dari LicenseUpgrader (RTD-063)
     * @param  array{product: Product, amount: int}|null  $renewal  penawaran dari LicenseRenewer (RTD-069)
     * @return array<string, mixed>
     */
    public static function presentLicense(License $license, ?array $upgrade = null, ?array $renewal = null): array
    {
        $timezone = config('app.display_timezone');

        return [
            'id' => $license->id,
            'key' => $license->isActive() ? $license->key : null,
            'productName' => $license->product_name,
            'productVersion' => $license->product_version,
            'edition' => $license->edition?->label(),
            'activationLimit' => $license->activation_limit,
            // Hanya lisensi aplikasi yang memakai server lisensi punya daftar domain.
            'activations' => $license->app_code !== null && $license->isActive() && $license->relationLoaded('activeActivations')
                ? $license->activeActivations->sortBy('activated_at')->values()->map(fn (LicenseActivation $activation): array => [
                    'id' => $activation->id,
                    'domain' => $activation->reported_domain,
                    'appVersion' => $activation->app_version,
                    'activatedAt' => $activation->activated_at->timezone($timezone)->translatedFormat('d M Y'),
                    'lastCheckedAt' => $activation->last_checked_at->timezone($timezone)->translatedFormat('d M Y H:i'),
                    'releaseUrl' => route('account.licenses.activations.release', [$license, $activation]),
                ])
                : null,
            // Rilis terbaru produk; yang dirilis setelah masa update berakhir tampil terkunci (RTD-064).
            'releases' => $license->relationLoaded('product') && $license->product?->relationLoaded('releases')
                ? $license->product->releases->map(fn (ProductRelease $release): array => [
                    'id' => $release->id,
                    'version' => $release->version,
                    'releasedAt' => $release->released_at->timezone($timezone)->translatedFormat('d M Y'),
                    'fileSize' => Number::fileSize($release->file_size, precision: 1),
                    'notesHtml' => $release->notesHtml(),
                    'covered' => $release->isCoveredBy($license),
                    'downloadUrl' => $license->isActive() && $release->isCoveredBy($license)
                        ? route('account.licenses.download', [$license, $release])
                        : null,
                ])->values()
                : [],
            'upgrade' => $upgrade === null ? null : [
                'productName' => $upgrade['product']->name,
                'price' => Number::currency($upgrade['amount'], in: $upgrade['product']->currency, locale: 'id', precision: 0),
                'url' => route('account.licenses.upgrade', $license),
            ],
            'renewal' => $renewal === null ? null : [
                'price' => Number::currency($renewal['amount'], in: $renewal['product']->currency, locale: 'id', precision: 0),
                // Perkiraan; nilai pasti dihitung saat pembayaran lunas.
                'newUntil' => ($license->updates_until->isFuture() ? $license->updates_until : now())
                    ->copy()->addMonthsNoOverflow(License::UPDATE_PERIOD_MONTHS)->timezone($timezone)->translatedFormat('d M Y'),
                'url' => route('account.licenses.renew', $license),
            ],
            'updatesUntil' => $license->updates_until->timezone($timezone)->translatedFormat('d M Y'),
            'hasUpdates' => $license->hasUpdateEntitlement(),
            'status' => $license->status->value,
            'statusLabel' => $license->status->label(),
            'orderUrl' => $license->relationLoaded('order') ? route('account.orders.show', $license->order) : null,
        ];
    }

    /**
     * Relasi untuk daftar rilis di kartu lisensi: 5 rilis terbaru per produk.
     *
     * @return array<string, \Closure>
     */
    public static function releaseRelations(): array
    {
        return [
            'product' => fn ($query) => $query->select('id'),
            'product.releases' => fn ($query) => $query->latest('released_at')->latest('id')->limit(5),
        ];
    }
}
