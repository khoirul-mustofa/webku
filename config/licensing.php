<?php

/*
 * Server lisensi aplikasi (RTD-047, ADR 0006).
 *
 * Private key penanda tangan token tidak pernah masuk git dan wajib dicadangkan
 * offline oleh pemilik: tanpa key ini, instalasi pembeli tidak bisa menerima token baru.
 */
return [

    // Path private key RSA (PEM). Buat dengan `php artisan license:generate-key`.
    'signing_key_path' => env('LICENSE_SIGNING_KEY_PATH') ?: storage_path('app/private/license/signing-key.pem'),

    // Header `kid` token; ganti saat kunci dirotasi.
    'signing_key_id' => env('LICENSE_SIGNING_KEY_ID', 'rakitide-1'),

    // Masa berlaku token. Aplikasi mengecek ulang tiap 7 hari, jadi lisensi yang dicabut
    // berhenti paling lambat saat token terakhirnya kedaluwarsa.
    'token_ttl_days' => 30,

    // Pembeli boleh melepas domain sendiri sekali dalam rentang ini; admin tanpa batas.
    'customer_release_cooldown_days' => 30,

    // Domain uji coba yang tidak memakai kuota aktivasi.
    'free_hosts' => ['localhost', '127.0.0.1', '::1'],
    'free_suffixes' => ['.localhost', '.test'],

];
