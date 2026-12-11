<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backup database + file upload (RTD-051)
    |--------------------------------------------------------------------------
    |
    | `php artisan app:backup` menulis dump database (gzip) dan arsip
    | storage/app/public ke folder ini, lalu menghapus backup yang lebih tua dari
    | `keep_days`. Folder harus di luar document root. Di staging: /home/rakitide/backups.
    |
    */

    // `?:` karena `BACKUP_PATH=` kosong di .env menghasilkan string kosong, bukan null.
    'path' => env('BACKUP_PATH') ?: storage_path('app/backups'),

    'keep_days' => (int) (env('BACKUP_KEEP_DAYS') ?: 14),

];
