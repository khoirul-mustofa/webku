# Security Rules

- Terapkan authorization server-side pada setiap resource/action.
- Default deny; least privilege; pisahkan role dan permission.
- Lindungi session/cookie, CSRF, XSS, injection, SSRF, file upload, dan mass assignment sesuai stack.
- Rate-limit login, reset password, endpoint sensitif, dan webhook sesuai kebutuhan.
- Simpan secret di secret manager/environment; rotasi jika terpapar.
- Redaksi token, password, payment details, dan PII dari log.
- Validasi MIME/type/ukuran file; simpan upload di lokasi non-executable.
- Gunakan MFA untuk admin bila didukung rancangan produk.
- Audit tindakan administratif dan perubahan status transaksi/lisensi.
- Buat threat review untuk auth, payment, license, dan file upload.
