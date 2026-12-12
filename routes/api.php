<?php

use App\Http\Controllers\Api\LicenseController;
use Illuminate\Support\Facades\Route;

// Server lisensi aplikasi (RTD-047, ADR 0006). Stateless, tanpa sesi dan CSRF.
Route::prefix('license')->name('api.license.')->group(function () {
    Route::post('/activate', [LicenseController::class, 'activate'])
        ->middleware('throttle:license-activation')
        ->name('activate');
    Route::get('/public-key', [LicenseController::class, 'publicKey'])
        ->middleware('throttle:60,1')
        ->name('public-key');
});
