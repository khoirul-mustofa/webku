# 06: Security Plan

## Prioritas
1. Authentication, password/session security, MFA admin bila tersedia.
2. Server-side authorization dan role/permission.
3. Input validation, output encoding, SQL/command injection prevention.
4. CSRF, XSS, SSRF, upload security, rate limiting.
5. Secret management, secure configuration, dependency updates.
6. Payment webhook verification, idempotency, auditability.
7. Logging, alerting, backup, incident response.

## Minimum controls
- Least privilege dan deny by default.
- TLS untuk koneksi publik.
- Secret tidak disimpan dalam Git.
- Admin routes dilindungi di backend.
- Audit perubahan penting. Implemented (RTD-034): tabel `audit_logs` mencatat buat/ubah/hapus artikel, kategori, produk; pembuatan staf dan perubahan role (`app:create-staff`); ganti/reset password; aktif/nonaktif 2FA dan buat ulang kode pemulihan. Perubahan konten dan log ditulis dalam satu transaksi DB. Hanya admin yang bisa membaca (memuat IP staf, termasuk data pribadi); tidak ada fitur ubah/hapus. Login gagal/berhasil belum dicatat (`Planned`).
- Backup terenkripsi dan uji restore berkala.
- Staging terpisah dari production.
- Security review untuk perubahan auth, payment, license, dan upload.
- Cookie `admin_sidebar` sengaja dikecualikan dari enkripsi karena ditulis JS; isinya hanya preferensi tampilan (`collapsed`/`expanded`) dan server hanya membandingkannya dengan string tetap.
- Upload gambar (Implemented, RTD-035): hanya staf, throttle 30/menit, whitelist JPG/PNG/WebP (SVG ditolak karena bisa memuat script), maks 5 MB dan 6000 px. File diproses ulang dengan GD lalu disimpan dengan nama UUID dan ekstensi dari MIME, sehingga metadata (termasuk lokasi GPS) dan isi non-gambar terbuang. Form artikel hanya menerima path yang cocok dengan pola upload dan ada di disk (`bail` mencegah path traversal mencapai Storage).
- Lupa/atur ulang password (Implemented, RTD-036): selain throttle per email dari password broker, middleware `ThrottleGuestAuthRequests` (dipasang lewat `fortify.middleware`) membatasi per IP: `POST /forgot-password` 5×/menit dan 20×/jam, `POST /reset-password` 10×/menit. Batas terlampaui dibalas error validasi pada field `email`; karena per IP, pesannya tidak membocorkan email mana yang terdaftar.
- Pembayaran (Implemented, RTD-043, ADR 0005): secret key Xendit hanya di server; nominal dari database; webhook diverifikasi token (timing-safe) lalu status diambil ulang dari API Xendit dan dicocokkan reference/amount/currency sebelum order lunas; idempotent dengan row lock; order hanya terlihat oleh pemiliknya (404 untuk orang lain); daftar order hanya admin. Log kegagalan Xendit tidak memuat data pelanggan.
- Registrasi pelanggan (Implemented, RTD-042): `POST /register` dibatasi per IP (5×/menit, 20×/jam) oleh middleware yang sama. Akun baru selalu tanpa role (`role`/`email_verified_at` tidak mass-assignable), email disimpan huruf kecil, dan `/akun` butuh email terverifikasi. Pesan "email sudah dipakai" di form daftar memang membuka keberadaan email (trade-off umum registrasi; dimitigasi throttle per IP). Ganti password/reset oleh pelanggan tidak masuk audit log (audit log khusus tindakan staf).
- Server MCP konten (Implemented, RTD-072, ADR 0008): token Sanctum bearer (disimpan hash SHA-256) dengan ability tunggal `content:draft`, berlaku maks 90 hari, maks 5 per staf, dibuat/dicabut sendiri di `/admin/akun/token-ai` di balik `password.confirm`, tercatat di audit log. Guard sesi Sanctum dimatikan (`config/sanctum.php` `guard => []`) sehingga cookie login tidak bisa memanggil endpoint token. Token pelanggan, token ber-ability lain, dan admin yang belum 2FA ditolak 403. AI hanya bisa membuat/mengubah draf milik pemilik token; kebocoran token terburuk menghasilkan draf yang tidak tampil publik. Gambar lewat MCP melalui `ImageUploader` yang sama (base64 maks 5 MB, tanpa fetch URL luar sehingga tidak ada SSRF).

## Incident
Isolasi dampak, rotasi secret yang terpapar, simpan bukti relevan, nilai data terdampak, pulihkan layanan, dan dokumentasikan tindakan. Jangan melakukan penghapusan bukti/log.
