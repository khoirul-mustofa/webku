<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\CheckoutController;
use App\Http\Controllers\Account\LicenseActivationController;
use App\Http\Controllers\Account\LicenseDownloadController;
use App\Http\Controllers\Account\LicenseRenewalController;
use App\Http\Controllers\Account\LicenseUpgradeController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Controllers\Webhooks\XenditWebhookController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/kategori/{category:slug}', [ArticleController::class, 'category'])->name('categories.show');

Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{slug}', [ProductController::class, 'show'])->name('products.show');

// Dokumen hukum dan kontak (RTD-058). Isi dokumen di resources/markdown/.
Route::get('/syarat-ketentuan', [PageController::class, 'legal'])->defaults('page', 'syarat-ketentuan')->name('pages.terms');
Route::get('/kebijakan-privasi', [PageController::class, 'legal'])->defaults('page', 'kebijakan-privasi')->name('pages.privacy');
Route::get('/kebijakan-refund', [PageController::class, 'legal'])->defaults('page', 'kebijakan-refund')->name('pages.refund');
Route::get('/kontak', [PageController::class, 'contact'])->name('pages.contact');

// Checkout (RTD-043): wajib login + email terverifikasi; nominal dihitung server.
Route::middleware(['auth', 'verified', 'noindex'])->group(function () {
    Route::get('/produk/{slug}/beli', [CheckoutController::class, 'start'])->name('checkout.start');
    Route::post('/produk/{slug}/beli', [CheckoutController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('checkout.store');
});

// Webhook Xendit: diverifikasi lewat header x-callback-token, bukan CSRF.
Route::post('/webhooks/xendit', XenditWebhookController::class)
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->middleware('throttle:120,1')
    ->name('webhooks.xendit');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Akun pelanggan (RTD-042). Profil tetap bisa dibuka sebelum verifikasi agar email yang salah bisa diperbaiki.
Route::prefix('akun')
    ->name('account.')
    ->middleware(['auth', 'noindex'])
    ->group(function () {
        Route::get('/', [AccountController::class, 'dashboard'])->middleware('verified')->name('dashboard');
        Route::get('/profil', [AccountController::class, 'profile'])->name('profile');
        Route::get('/pesanan/{order}', [OrderController::class, 'show'])->middleware('verified')->name('orders.show');
        Route::get('/lisensi/{license}/unduh/{release}', [LicenseDownloadController::class, 'download'])
            ->middleware(['verified', 'throttle:10,1'])
            ->name('licenses.download');
        Route::post('/lisensi/{license}/aktivasi/{activation}/lepas', [LicenseActivationController::class, 'release'])
            ->middleware(['verified', 'throttle:10,1'])
            ->name('licenses.activations.release');
        Route::post('/lisensi/{license}/upgrade', [LicenseUpgradeController::class, 'store'])
            ->middleware(['verified', 'throttle:10,1'])
            ->name('licenses.upgrade');
        Route::post('/lisensi/{license}/perpanjang', [LicenseRenewalController::class, 'store'])
            ->middleware(['verified', 'throttle:10,1'])
            ->name('licenses.renew');
    });

// Panel admin: hanya staf (admin/editor). Otorisasi per resource lewat Policy.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:access-admin', 'noindex', 'admin.2fa'])
    ->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::resource('articles', Admin\ArticleController::class)->except('show');
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::get('/products/{product}/releases', [Admin\ProductReleaseController::class, 'index'])->name('products.releases.index');
        Route::post('/products/{product}/releases', [Admin\ProductReleaseController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('products.releases.store');
        Route::delete('/products/{product}/releases/{release}', [Admin\ProductReleaseController::class, 'destroy'])->name('products.releases.destroy');
        Route::post('/uploads/images', Admin\ImageUploadController::class)
            ->middleware('throttle:30,1')
            ->name('uploads.images');
        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/refund', [Admin\OrderController::class, 'refund'])
            ->middleware('throttle:10,1')
            ->name('orders.refund');
        Route::get('/licenses', [Admin\LicenseController::class, 'index'])->name('licenses.index');
        Route::post('/licenses/{license}/activations/{activation}/release', [Admin\LicenseController::class, 'releaseActivation'])
            ->middleware('throttle:30,1')
            ->name('licenses.activations.release');
        Route::get('/audit-log', Admin\AuditLogController::class)->name('audit-logs.index');
        Route::get('/akun/password', [Admin\AccountController::class, 'password'])->name('account.password');
        Route::get('/akun/keamanan', [Admin\AccountController::class, 'security'])
            ->middleware('password.confirm')
            ->name('account.security');
        // Token AI untuk server MCP konten (ADR 0008).
        Route::middleware('password.confirm')->group(function () {
            Route::get('/akun/token-ai', [Admin\AiTokenController::class, 'index'])->name('account.ai-tokens.index');
            Route::post('/akun/token-ai', [Admin\AiTokenController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('account.ai-tokens.store');
            Route::delete('/akun/token-ai/{token}', [Admin\AiTokenController::class, 'destroy'])
                ->whereNumber('token')
                ->name('account.ai-tokens.destroy');
        });
    });
