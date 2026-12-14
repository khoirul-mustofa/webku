<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas pengelola dan kontak publik
    |--------------------------------------------------------------------------
    |
    | Tampil di halaman Kontak, footer, dan dokumen hukum (Syarat & Ketentuan,
    | Kebijakan Privasi, Kebijakan Refund). Kosongkan yang belum ada; halaman
    | hanya menampilkan kontak yang terisi.
    |
    */

    'owner' => env('SITE_OWNER_NAME') ?: env('APP_NAME', 'RakitIde'),

    'contact' => [
        'email' => env('SITE_CONTACT_EMAIL') ?: null,
        // Nomor WhatsApp format internasional tanpa tanda plus, mis. 6281234567890.
        'whatsapp' => env('SITE_CONTACT_WHATSAPP') ?: null,
        'city' => env('SITE_CITY') ?: null,
        // Alamat lengkap pengelola; tampil di halaman Kontak dan dokumen hukum.
        'address' => env('SITE_ADDRESS') ?: null,
    ],

];
