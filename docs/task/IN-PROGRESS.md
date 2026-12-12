# In Progress

Sebelum mulai, pindahkan task dari `BACKLOG.md` ke file ini dan lengkapi owner/agent, branch, scope, acceptance criteria, serta rencana test.

## RTD-002: Tetapkan stack dan arsitektur melalui ADR

- Owner/agent: Claude Code (draf), keputusan: pemilik produk
- Branch: `feat/RTD-007-public-pages` (ADR disertakan karena halaman publik bergantung pada keputusan rendering)
- Scope: keputusan stack dan pola rendering di `docs/adr/0001-stack-dan-rendering-halaman-publik.md`.
- Acceptance criteria:
  - [x] Stack dan alasan keputusan terdokumentasi
  - [x] Disetujui pemilik produk (2026-12-11): semua halaman/frontend memakai Vue.js rilis terbaru via Inertia + SSR → ADR `Accepted`
  - [ ] Dokumen deployment final (proses SSR di server) setelah hosting production ditetapkan (staging sudah: `docs/10`, RTD-050)
- Status: keputusan diterima; dokumentasi diperbarui.

## RTD-031: Upgrade Inertia.js ke v3

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11)
- Branch: `feat/RTD-007-public-pages` (perubahan RTD-007 belum di-commit; pisahkan ke `chore/RTD-031-inertia-v3` saat commit bila memungkinkan)
- Scope: `inertiajs/inertia-laravel` ^2 → ^3, `@inertiajs/vue3` ^2 → ^3, publish `config/inertia.php`, sesuaikan dokumentasi.
- Non-goals: upgrade Vite 6 → 8, `laravel-vite-plugin` 3, `@vitejs/plugin-vue` 6, plugin opsional `@inertiajs/vite` (SSR otomatis saat `npm run dev`); butuh task terpisah.
- Acceptance criteria:
  - [x] Paket v3 terpasang (`inertiajs/inertia-laravel` v3.8.0, `@inertiajs/vue3` 3.11.0)
  - [x] `config/inertia.php` dipublish; `pages.paths` = `resources/js/Pages`
  - [x] `npm run build` (client + SSR) berhasil; `php artisan test` lulus (12 test)
  - [x] SSR merender HTML (`data-server-rendered`), hydration dan navigasi SPA berjalan tanpa error console
  - [ ] Review pemilik produk
- Status: menunggu review.

## RTD-032: Auth staf (Fortify) dan panel admin konten

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11)
- Branch: `feat/RTD-032-auth-admin`
- Scope: login/logout/lupa & ganti password (Fortify, halaman Vue), role `admin`/`editor`, gate + Policy, command `app:create-staff`, panel `/admin` (dashboard, CRUD artikel, kategori, produk), noindex, terjemahan validasi Bahasa Indonesia, ADR 0002.
- Non-goals: registrasi/akun pelanggan, verifikasi email, 2FA/passkeys, audit log, upload gambar, pratinjau Markdown, order/payment/license.
- Acceptance criteria:
  - [x] Tamu diarahkan ke login; user non-staf 403; editor tidak bisa mengelola produk (test matriks Policy)
  - [x] CRUD artikel/kategori/produk dengan validasi server dan pesan Bahasa Indonesia
  - [x] Slug otomatis + unik; artikel terjadwal memakai zona waktu tampilan; `author_id` tidak bisa diisi dari form
  - [x] Login di-rate-limit; lupa password tidak membocorkan email terdaftar
  - [x] Halaman auth/admin `noindex`
  - [x] `php artisan test`: 68 test lulus; `vendor/bin/pint` lulus; `npm run build` sukses
  - [x] Diuji manual di browser: login, daftar artikel, error validasi, buat/terbitkan, hapus artikel; console tanpa error
  - [ ] Review pemilik produk + persetujuan strategi role (ADR 0002 masih `Proposed`)
- Status: menunggu review.

## RTD-033: 2FA (TOTP) untuk akun staf

- Owner/agent: Claude Code (lanjutan RTD-032, 2026-12-11)
- Branch: `feat/RTD-033-staff-2fa` (dibuat dari `feat/RTD-032-auth-admin` karena bergantung pada auth staf yang belum di-merge)
- Scope: fitur 2FA Fortify (konfirmasi kode + konfirmasi password), kolom 2FA di `users`, halaman `Auth/TwoFactorChallenge` dan `Admin/Account/Security`, middleware `admin.2fa` yang mewajibkan 2FA untuk admin, rate limit challenge, terjemahan pesan 2FA, dokumentasi.
- Non-goals: passkeys/WebAuthn, 2FA wajib untuk editor, prosedur pemulihan akun admin oleh admin lain (UI), audit log (RTD-034).
- Acceptance criteria:
  - [x] Login staf ber-2FA butuh kode TOTP atau kode pemulihan; kode salah ditolak dengan pesan Bahasa Indonesia
  - [x] Kode pemulihan sekali pakai; bisa dibuat ulang
  - [x] Admin tanpa 2FA tidak bisa memakai panel admin selain halaman keamanan/password; editor tidak dipaksa
  - [x] `AUTH_REQUIRE_ADMIN_2FA=false` diabaikan di production
  - [x] Pengaturan 2FA butuh konfirmasi password; secret/QR/kode pemulihan tidak dikirim di luar langkah yang membutuhkannya
  - [x] Challenge di-rate-limit 5×/menit
  - [x] `php artisan test`: 80 test lulus; `vendor/bin/pint` lulus; `npm run build` sukses
  - [x] Diuji manual di browser: redirect wajib 2FA → konfirmasi password → aktifkan → kode salah ditolak → kode benar → kode pemulihan tampil → logout → login → challenge dengan kode pemulihan → `/admin`; console tanpa error
  - [ ] Review pemilik produk
- Status: menunggu review.

## RTD-062: Persiapan go-live production

- Owner/agent: Claude Code (mulai 2026-12-12)
- Branch: `feat/RTD-062-go-live-preflight` (tahap 1)
- Scope: command `app:preflight`, Reply-To global ke kontak support, checklist go-live di docs/10, eksekusi checklist di server.
- Non-goals: pindah hosting, CDN, error tracking eksternal.
- Acceptance criteria:
  - [x] `app:preflight` memeriksa env, Xendit live, email, akun/konten demo, 2FA admin, SSR, backup, failed jobs (2 test)
  - [x] Email membalas ke `SITE_CONTACT_EMAIL`
  - [ ] Akun Xendit live aktif; kunci + webhook live terpasang (menunggu verifikasi Xendit 1-3 hari sejak 2026-12-12)
  - [ ] `APP_ENV=production`, akun/konten demo dibersihkan, `app:preflight` tanpa GAGAL
  - [x] Email lolos mail-tester 10/10 (SPF, DKIM, DMARC pass; 2026-12-12)
  - [ ] Transaksi uji live + refund berhasil; sitemap dikirim ke Search Console
- Status: tahap 1 selesai; menunggu Xendit.
