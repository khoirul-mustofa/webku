# 0002: Autentikasi dan role staf

- Status: **Proposed**. Pemakaian Laravel Fortify sudah disetujui pemilik produk (2026-12-11); strategi role menunggu persetujuan (task RTD-032)
- Tanggal / owner: 2026-12-11 / Claude Code (diusulkan untuk Khoirul Mustofa)

## Context
Panel admin untuk mengelola artikel, kategori, dan produk butuh login dan otorisasi. Semua halaman memakai Vue + Inertia (ADR 0001), jadi UI auth harus berupa halaman Vue. Akun pelanggan, checkout, dan lisensi belum dibangun, dan keputusan bisnisnya belum diambil (RTD-001).

## Decision
1. **Laravel Fortify** (`laravel/fortify`) sebagai backend auth tanpa UI. Halaman auth dibuat sendiri di `resources/js/Pages/Auth/` dan didaftarkan di `App\Providers\FortifyServiceProvider` (`Fortify::loginView`, dst).
2. Fitur Fortify yang aktif hanya **reset password** dan **ganti password**, ditambah login/logout bawaan. **Registrasi publik, verifikasi email, dan passkeys belum diaktifkan.** 2FA TOTP ditambahkan di RTD-033 (poin 8).
3. **Role staf disimpan di kolom `users.role`** (nullable, enum PHP `App\Enums\UserRole`: `admin`, `editor`). `null` berarti bukan staf. Kolom ini tidak mass-assignable.
4. Otorisasi:
   - gate `access-admin` untuk seluruh `/admin`;
   - Policy per model: artikel dan kategori boleh dikelola admin + editor, produk hanya admin.
5. Akun staf dibuat lewat `php artisan app:create-staff`, bukan lewat form publik.
6. Halaman auth dan admin dikirim dengan header `X-Robots-Tag: noindex, nofollow` (middleware `noindex`) dan meta robots `noindex`.
7. Login di-rate-limit 5×/menit per email+IP. Respons lupa password dibuat sama untuk email terdaftar maupun tidak (`App\Http\Responses\PasswordResetLinkFailedResponse`) untuk mencegah user enumeration.
8. **2FA TOTP (RTD-033):** `Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])`. Wajib untuk role `admin` (middleware `admin.2fa`; bisa dimatikan lewat `AUTH_REQUIRE_ADMIN_2FA=false` hanya di non-production), opsional untuk `editor`. Challenge di-rate-limit 5×/menit per sesi login. Recovery codes 8 buah, sekali pakai.

## Alternatives considered
- **Auth manual tanpa paket:** tanpa dependency, tetapi lebih banyak kode keamanan yang harus dirawat. Ditolak pemilik produk.
- **Laravel starter kit (Vue):** cepat, tetapi membawa banyak halaman dan struktur yang belum dibutuhkan dan berbeda dari pola repo.
- **`spatie/laravel-permission`:** role/permission granular di database. Ditunda sampai kebutuhan permission per fitur jelas, karena saat ini dua role tetap sudah cukup.

## Consequences
- Menambah dependency `laravel/fortify` (beserta paket passkeys yang ikut terpasang walau belum dipakai).
- Menambah role baru berarti mengubah enum, policy, dan test matriks hak akses.
- Akun pelanggan (RTD-042, ADR 0004): `Features::registration()`, `emailVerification()`, dan `updateProfileInformation()` aktif; login mengarahkan staf ke `/admin` dan pelanggan ke `/akun` (`App\Http\Responses\LoginResponse`). Pelanggan yang membuka `/admin` tetap 403.
- Audit log tindakan admin belum ada (RTD-034).
- Admin yang kehilangan perangkat autentikator dan semua kode pemulihan tidak bisa masuk sendiri; pemulihan butuh admin lain atau akses server (hapus kolom 2FA user tersebut). Prosedurnya perlu dibakukan sebelum launch.
