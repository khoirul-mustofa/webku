<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/kategori/{category:slug}', [ArticleController::class, 'category'])->name('categories.show');

Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{slug}', [ProductController::class, 'show'])->name('products.show');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Akun pelanggan (RTD-042). Profil tetap bisa dibuka sebelum verifikasi agar email yang salah bisa diperbaiki.
Route::prefix('akun')
    ->name('account.')
    ->middleware(['auth', 'noindex'])
    ->group(function () {
        Route::get('/', [AccountController::class, 'dashboard'])->middleware('verified')->name('dashboard');
        Route::get('/profil', [AccountController::class, 'profile'])->name('profile');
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
        Route::post('/uploads/images', Admin\ImageUploadController::class)
            ->middleware('throttle:30,1')
            ->name('uploads.images');
        Route::get('/audit-log', Admin\AuditLogController::class)->name('audit-logs.index');
        Route::get('/akun/password', [Admin\AccountController::class, 'password'])->name('account.password');
        Route::get('/akun/keamanan', [Admin\AccountController::class, 'security'])
            ->middleware('password.confirm')
            ->name('account.security');
    });
