# 14: Environment Variables

Daftar ini harus diselaraskan dengan file config dan penggunaan aktual. Jangan mencatat nilai secret.

| Variable | Tujuan | Required | Catatan |
|---|---|---:|---|
| `APP_ENV` | Environment aplikasi | Ya | development/staging/production sesuai stack |
| `APP_NAME` | Nama situs di title, OG, header | Ya | `RakitIde` |
| `APP_LOCALE` | Bahasa aplikasi dan format tanggal | Ya | `id` |
| `APP_URL` | Base URL aplikasi | Ya | Jangan gunakan URL localhost di production |
| `DATABASE_URL` | Koneksi database | Ya | Simpan aman |
| `REDIS_URL` | Cache/queue jika dipakai | Kondisional | Jangan dokumentasikan credential |
| `APP_DISPLAY_TIMEZONE` | Zona waktu input/tampilan tanggal di UI admin (data tetap UTC) | Opsional | Default `Asia/Jakarta` |
| `AUTH_REQUIRE_ADMIN_2FA` | Admin wajib mengaktifkan 2FA sebelum memakai panel admin (`config/auth.php`) | Opsional | Default `true`. Nilai `false` hanya berlaku di non-production (memudahkan dev lokal); di production 2FA admin selalu wajib |
| `INERTIA_SSR_ENABLED` | Mengaktifkan server-side rendering Inertia (`config/inertia.php`) | Opsional | Default `true`; wajib `true` di production demi SEO |
| `INERTIA_SSR_URL` | URL server SSR Inertia | Opsional | Default `http://127.0.0.1:13714` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Pengiriman email verifikasi akun dan reset password | Ya (production) | Lokal `log` (email masuk `storage/logs/laravel.log`). Production wajib SMTP/layanan email nyata, kalau tidak pelanggan tidak bisa memverifikasi akun (RTD-042). `MAIL_PASSWORD` rahasia |
| `XENDIT_SECRET_KEY` | Secret API Xendit | Kondisional | Server-side only |
| `XENDIT_WEBHOOK_TOKEN` | Verifikasi webhook jika mekanisme yang dipakai memerlukannya | Kondisional | Ikuti dokumentasi resmi dan konfigurasi akun |

Tambahkan variabel lain hanya setelah benar-benar digunakan. Catat nama, fungsi, required/optional, environment scope, dan prosedur rotasi, bukan nilainya.
