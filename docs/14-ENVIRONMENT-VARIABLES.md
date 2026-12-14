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
| `INERTIA_SSR_URL` | URL server SSR Inertia | Opsional | Default `http://127.0.0.1:13714`; dengan socket cukup `http://localhost` (host diabaikan) |
| `INERTIA_SSR_SOCKET` | Path Unix socket server SSR (hosting bersama, RTD-050). Dibaca Laravel (`config('inertia.ssr.socket')`) dan oleh Node saat start (`scripts/ssr-supervise.sh`) | Opsional | Kosong = TCP lewat `INERTIA_SSR_URL`. Path maks ~107 karakter |
| `BACKUP_PATH` | Folder backup `app:backup` (RTD-051), harus di luar document root | Opsional | Default `storage/app/backups`; staging `/home/rakitide/backups` |
| `BACKUP_KEEP_DAYS` | Umur maksimal backup sebelum dihapus | Opsional | Default `14` |
| `SITE_OWNER_NAME` | Nama pengelola situs di dokumen hukum dan halaman Kontak (RTD-058) | Wajib sebelum production | Default `APP_NAME` |
| `SITE_CONTACT_EMAIL` | Email kontak publik | Wajib sebelum production | Kosong = tidak tampil |
| `SITE_CONTACT_WHATSAPP` | Nomor WhatsApp, format internasional tanpa `+` (mis. `6281234567890`) | Opsional | Kosong = tidak tampil |
| `SITE_CITY` | Kota pengelola di halaman Kontak | Opsional | |
| `SITE_ADDRESS` | Alamat lengkap pengelola di halaman Kontak dan dokumen hukum (RTD-074) | Disarankan sebelum production | Kosong = halaman Kontak memakai `SITE_CITY` |
| `MAIL_REPLY_TO_ADDRESS` | Alamat Reply-To semua email (RTD-062) | Opsional | Kosong = memakai `SITE_CONTACT_EMAIL`; keduanya kosong = tanpa Reply-To |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Pengiriman email verifikasi akun dan reset password | Ya (production) | Lokal `log` (email masuk `storage/logs/laravel.log`). Production wajib SMTP/layanan email nyata, kalau tidak pelanggan tidak bisa memverifikasi akun (RTD-042). `MAIL_PASSWORD` rahasia |
| `XENDIT_SECRET_KEY` | Secret API key Xendit untuk membuat dan membaca Payment Session (`config/services.php`) | Ya untuk checkout | Server-side only. Harus **secret key** (`xnd_development_...` di test mode, `xnd_production_...` di live), bukan public key `xnd_public_...`. Kosong: checkout menampilkan "Pembayaran sedang tidak tersedia". Butuh permission Money-in write |
| `XENDIT_WEBHOOK_TOKEN` | Verification token webhook dari dashboard Xendit (Settings → Webhooks), dicocokkan dengan header `x-callback-token` | Ya untuk checkout | Rahasia. Kosong: semua webhook ditolak 401 |
| `XENDIT_BASE_URL` | Base URL API Xendit | Opsional | Default `https://api.xendit.co` (test/live dibedakan oleh key) |
| `XENDIT_SESSION_TTL_MINUTES` | Masa berlaku sesi pembayaran | Opsional | Default `1440` (24 jam) |
| `LICENSE_SIGNING_KEY_PATH` | Path private key RSA penanda tangan token lisensi (RTD-047, `config/licensing.php`) | Wajib untuk menjual aplikasi berlisensi | Default `storage/app/private/license/signing-key.pem`. Buat dengan `php artisan license:generate-key`. Rahasia, di luar git dan document root; **cadangkan offline**, bila hilang instalasi pembeli tidak bisa menerima token baru |
| `LICENSE_SIGNING_KEY_ID` | Header `kid` token lisensi | Opsional | Default `rakitide-1`; ganti saat kunci dirotasi |

Tambahkan variabel lain hanya setelah benar-benar digunakan. Catat nama, fungsi, required/optional, environment scope, dan prosedur rotasi, bukan nilainya.
