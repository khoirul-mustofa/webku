<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cadangan bila webhook Xendit hilang (RTD-046).
Schedule::command('orders:reconcile')->everyTenMinutes()->withoutOverlapping();

// Backup harian database + file upload (RTD-051).
Schedule::command('app:backup')->dailyAt('02:00')->timezone(config('app.display_timezone'))->withoutOverlapping();

// Hapus gambar upload yang tidak dipakai konten, setelah backup harian (RTD-061).
Schedule::command('images:prune')->dailyAt('03:00')->timezone(config('app.display_timezone'))->withoutOverlapping();
