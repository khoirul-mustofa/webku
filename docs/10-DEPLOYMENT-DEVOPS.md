# 10: Deployment & DevOps

- Gunakan environment terpisah: local/development, staging, production.
- Lindungi secret melalui secret manager atau environment injection.
- Terapkan CI untuk lint, test, build, dan pemeriksaan keamanan yang tersedia.
- Deploy melalui proses yang dapat diaudit dan diulang.
- Jalankan migration dengan prosedur terkontrol dan backup/rollback plan.
- Sediakan health checks, structured logs, metrics, alerts, dan error tracking.
- Uji backup restore berkala; backup yang belum pernah diuji restore belum terbukti dapat dipulihkan.
- Frontend Vue + Inertia SSR (ADR 0001): server butuh Node.js; build dengan `npm ci && npm run build` (client + `bootstrap/ssr/`), jalankan `php artisan inertia:start-ssr` sebagai proses yang diawasi (supervisor/systemd) dan restart (`php artisan inertia:stop-ssr`) setiap deploy. Tambahkan health check untuk proses SSR (`GET http://127.0.0.1:13714/health`). Pastikan proses SSR sudah siap sebelum menerima trafik: request yang masuk sebelum SSR siap dirender tanpa SSR.
- Upload gambar (RTD-035) disimpan di disk `public` (`storage/app/public/uploads/`) dan disajikan lewat symlink `public/storage`: jalankan `php artisan storage:link` sekali per server/release, sertakan folder ini di backup, dan pastikan PHP punya ekstensi `gd` (dengan dukungan JPEG, PNG, WebP) dan `exif`. Batas upload 5 MB: sesuaikan `upload_max_filesize`/`post_max_size` PHP dan `client_max_body_size` web server bila lebih kecil.
- Dokumentasikan versi runtime, build command, deploy command, domain, DNS, storage, dan rollback setelah ditetapkan.

## Staging saat ini (Implemented, RTD-049)

Situs uji `https://rakitide.my.id` di shared hosting cPanel + CloudLinux (LiteSpeed). Belum production.

| Hal | Nilai |
|---|---|
| Akses | SSH `rakitide@rakitide.my.id` port 22, key `ed25519` (alias lokal `rakitide` di `~/.ssh/config`) |
| Runtime | PHP 8.4 (`/usr/local/bin/php`), Composer, Git, MySQL. Node tidak ada di PATH; SSR memakai `/opt/alt/alt-nodejs22/root/usr/bin/node` (CloudLinux) langsung |
| Kode | `/home/rakitide/rakitide-app` (clone `origin/main` dari GitHub) |
| Document root | `~/public_html` adalah symlink ke `rakitide-app/public`; isi bawaan hosting disimpan di `~/public_html.bak` |
| Environment | `APP_ENV=staging`, `APP_DEBUG=false`, `robots.txt` otomatis `Disallow: /`, `SESSION_SECURE_COOKIE=true`, log `daily` |
| SSR | Aktif (RTD-050). `node bootstrap/ssr/ssr.js` mendengarkan di Unix socket `storage/framework/ssr.sock` (izin 600), bukan port TCP, karena port `127.0.0.1` di hosting bersama bisa diakses akun lain. `.env`: `INERTIA_SSR_ENABLED=true`, `INERTIA_SSR_SOCKET=/home/rakitide/rakitide-app/storage/framework/ssr.sock`, `INERTIA_SSR_URL=http://localhost`. Proses dijaga `scripts/ssr-supervise.sh` (cron tiap menit, start ulang bila `/health` gagal; log `storage/logs/ssr.log`). Bundel SSR mandiri (`ssr.noExternal`), jadi server tidak butuh `node_modules`. Panel admin tidak di-SSR |
| Database | MySQL `rakitide_app` / user `rakitide_app` (dibuat lewat cPanel UAPI, password acak hanya di `.env` server) |
| Email | SMTP hosting, akun `noreply@rakitide.my.id`, `MAIL_HOST=rakitide.my.id` port 465 (`smtps`). Resolver server belum mengenal `mail.rakitide.my.id` saat setup; sertifikat berlaku untuk `rakitide.my.id` |
| Cron | Setiap menit: `schedule:run` (menjalankan `orders:reconcile` tiap 10 menit, `app:backup` setiap 02.00 WIB, `images:prune` setiap 03.00 WIB, dan `licenses:remind-renewal` setiap 09.00 WIB), `queue:work --stop-when-empty --max-time=55` (tanpa worker permanen), dan `scripts/ssr-supervise.sh` |
| Upload | `php artisan storage:link` sudah dijalankan |
| Ubah crontab | Tulis ke file lalu `crontab file` dan cek `crontab -l`. Pipe `crontab -l \| ... \| crontab -` pernah mengosongkan crontab di server ini |

Deploy berikutnya dari komputer developer (main harus bersih dan sama dengan `origin/main`):

```bash
scripts/deploy-staging.sh
```

Skrip membangun aset Vite di lokal, mengirim `main` sebagai git bundle lewat SSH (server tidak menarik dari GitHub karena hosting memblokir koneksi keluar ke GitHub sejak 2026-12-12, RTD-067; bundle diunggah sebelum maintenance mode), menyalakan maintenance mode, `git reset --hard origin/main` di server, `composer install --no-dev`, mengunggah `public/build` dan `bootstrap/ssr`, lalu `migrate --force`, `optimize`, `queue:restart`, `scripts/ssr-supervise.sh restart` (memuat bundel SSR baru), dan `up`; terakhir memperingatkan bila beranda tidak ter-render SSR. Bila satu langkah gagal, situs tetap di maintenance mode sampai skrip dijalankan ulang dengan sukses.

**PHP untuk web:** situs memakai PHP 8.4 dari CloudLinux ("Select PHP Version"), yang punya `pdo_mysql`. Jangan mengubah PHP domain lewat cPanel **MultiPHP Manager**: menu itu menulis `AddHandler application/x-httpd-ea-php84` ke `public/.htaccess`, dan `ea-php84` di server ini tidak punya driver MySQL sehingga semua halaman error 500 (`could not find driver`, terjadi 2026-12-11, RTD-052). Bila terjadi, jalankan `git checkout -- public/.htaccess` di server; `scripts/deploy-staging.sh` juga memulihkannya karena memakai `git reset --hard`, dan skrip gagal bila `/` atau `/login` tidak 200.

Akun admin dibuat lewat `ssh rakitide`, lalu `cd rakitide-app && php artisan app:create-staff --email=... --role=admin`.

### Backup (RTD-051)

- `php artisan app:backup` (terjadwal setiap 02.00 WIB) menulis `db-<waktu UTC>.sql.gz` (mysqldump `--single-transaction`, diverifikasi `gzip -t`) dan `uploads-<waktu>.tar.gz` (`storage/app/public`) ke `BACKUP_PATH` (staging: `/home/rakitide/backups`, di luar document root, folder 700, file 600). Backup lebih tua dari `BACKUP_KEEP_DAYS` (14) dihapus. Password database lewat file opsi sementara, tidak lewat argumen proses. Kegagalan tercatat di log Laravel (`Backup failed`).

### Gambar upload (RTD-061)

- Setiap upload menyimpan gambar asli (maks 2000 px) dan thumbnail `<uuid>.thumb.webp` lebar 800 px. Kartu, ikon, dan strip galeri memakai thumbnail; galeri utama memakai `srcset`.
- `php artisan images:thumbnails` membuat thumbnail untuk upload lama yang belum punya (aman diulang; `--force` membuat ulang). Jalankan sekali setelah deploy RTD-061 dan setelah restore backup lama.
- `php artisan images:prune` (terjadwal 03.00 WIB, setelah backup) menghapus upload yang tidak dipakai artikel/produk mana pun (sampul, ikon, galeri, gambar di isi Markdown) beserta thumbnail-nya, hanya bila lebih tua dari `--days` (default 2) agar gambar yang baru diunggah tetapi formnya belum disimpan tidak ikut terhapus. Cek dulu dengan `--dry-run`. File yang terhapus masih ada di backup 14 hari.
- Salinan di luar server: jalankan `scripts/pull-backups.sh` dari komputer developer (default ke `~/RakitIde-backups`, hanya file baru, dicek `gzip -t`). Disarankan minimal seminggu sekali; backup berisi data pelanggan, jadi simpan di folder pribadi.
- Restore (sudah diuji ke database sementara, hasil identik):
  1. `php artisan down`
  2. `gunzip -c db-....sql.gz | mysql <database>` (kredensial dari `.env`, lewat `--defaults-extra-file` berizin 600)
  3. `tar xzf uploads-....tar.gz -C storage/app`
  4. `php artisan migrate --force && php artisan optimize && php artisan up`

### Kunci server lisensi (RTD-047)

- Sekali per server: `php artisan license:generate-key` membuat private key RSA 3072-bit di `storage/app/private/license/signing-key.pem` (izin 600, di luar git dan document root) dan public key `signing-key.pub.pem` di sebelahnya. Perintah menolak menimpa kunci yang sudah ada kecuali `--force`.
- **Cadangkan private key offline** (mis. `scp rakitide:rakitide-app/storage/app/private/license/signing-key.pem` ke penyimpanan pribadi terenkripsi). `app:backup` tidak menyertakannya. Bila hilang, semua instalasi pembeli butuh rilis baru dengan public key baru.
- Public key dibundel di rilis aplikasi (Web School: `storage/app/keys/public_key.pem`) dan tersedia di `/api/license/public-key`.
- `app:preflight` GAGAL bila private key tidak bisa dibaca.

### Rilis produk (RTD-064)

- ZIP rilis disimpan di `storage/app/private/releases/` (di luar git dan document root) dan **tidak ikut `app:backup`** karena ukurannya besar dan berulang setiap hari. Simpan ZIP asli setiap rilis di komputer pengembang; bila server dipulihkan, unggah ulang lewat admin atau `releases:add`. Penyimpangan dari ADR 0006 (Consequences) ini disengaja.
- Unggah lewat form admin dibatasi 200 MB dan `upload_max_filesize` PHP web (CLI staging: 100 MB). File lebih besar: `scp web-school-3.0.0.zip rakitide:~/` lalu `php artisan releases:add web-school-pro 3.0.0 ~/web-school-3.0.0.zip --notes=~/catatan.md`, kemudian hapus file di home.
- Unduhan membuat salinan ber-watermark di folder temp sistem lalu menghapusnya setelah terkirim; butuh ekstensi PHP `zip` dan ruang temp seukuran ZIP.

### Monitoring (RTD-051)

- `.github/workflows/uptime.yml`: GitHub Actions setiap 15 menit mengecek `/`, `/login`, `/sitemap.xml` (harus 200, dengan retry) dan SSR beranda (`data-server-rendered`). Bila gagal, GitHub mengirim email ke akun yang terakhir mengubah jadwal `cron` workflow. Bisa dijalankan manual dari tab Actions (`workflow_dispatch`). Jadwal GitHub bisa terlambat beberapa menit, dan workflow terjadwal di repo publik nonaktif otomatis setelah 60 hari tanpa aktivitas repo (aktifkan lagi dari tab Actions).
- Belum dipantau: umur backup terakhir (cek `ls -lt ~/backups` saat menyalin backup) dan error aplikasi (lihat `storage/logs`).

## Go-live production di server yang sama (RTD-062)

Keputusan pemilik produk (2026-12-12): production tetap di `rakitide.my.id`, yaitu server staging di atas dinaikkan menjadi production. Status: **Planned**, menunggu aktivasi akun Xendit live.

`php artisan app:preflight` memeriksa syarat go-live dari kondisi nyata server: GAGAL wajib diperbaiki (exit code 1), PERINGATAN dicek manual. Jalankan setelah setiap langkah di bawah.

1. **Xendit live** (setelah verifikasi bisnis disetujui): buat secret key mode live dengan permission Money-in write, atur URL webhook mode live ke `https://rakitide.my.id/webhooks/xendit`, salin verification token mode live. Metode pembayaran yang butuh dokumen tambahan diaktifkan dari dashboard Xendit.
2. **`.env` server** (diedit pemilik/agent di server, tidak lewat chat): `APP_ENV=production`, `XENDIT_SECRET_KEY` dan `XENDIT_WEBHOOK_TOKEN` live, `SITE_OWNER_NAME` (nama pemilik/usaha untuk dokumen hukum), lalu `php artisan config:cache`. Dengan `APP_ENV=production`: robots.txt mengizinkan Google, 2FA admin tidak bisa dimatikan, seeder demo menolak jalan.
3. **Akun:** buat admin asli (`app:create-staff --role=admin`), login dan aktifkan 2FA, lalu hapus akun demo `@rakitide.test`.
4. **Konten:** ganti atau hapus artikel/produk contoh dari seeder; isi ikon dan screenshot produk asli.
5. **Email:** email dikirim dari `noreply@rakitide.my.id` (SMTP cPanel), Reply-To ke `SITE_CONTACT_EMAIL`. DNS sudah punya SPF, DKIM (`default._domainkey`), DMARC `p=none`, MX. Uji skor di mail-tester.com sebelum go-live.
6. **Transaksi uji live:** beli produk termurah dengan uang asli, cek order `paid`, lisensi terbit, email masuk inbox, lalu refund lewat dashboard Xendit + Admin → Pesanan.
7. **Setelah live:** `app:preflight` tanpa GAGAL; daftarkan domain di Google Search Console dan kirim `https://rakitide.my.id/sitemap.xml`; perbarui CLAUDE.md (staging tidak lagi "tidak diindeks").
