# Bugs

Belum ada bug terverifikasi yang dicatat.

Format:
- ID
- Severity / priority
- Affected version/commit
- Steps to reproduce
- Expected vs actual
- Impact
- Workaround
- Linked task
- Regression test

## RTD-052: Staging error 500 setelah handler PHP diubah lewat cPanel

- Status: Fixed (2026-12-11)
- Gejala: semua halaman `rakitide.my.id` menampilkan "Terjadi kesalahan" (500); log: `could not find driver (Connection: mysql)`.
- Penyebab: cPanel MultiPHP Manager menambahkan `AddHandler application/x-httpd-ea-php84` ke `public/.htaccess`; `ea-php84` tidak punya `pdo_mysql`, berbeda dengan PHP 8.4 CloudLinux yang dipakai sebelumnya.
- Perbaikan: `public/.htaccess` dikembalikan ke versi repo; skrip deploy kini menjalankan health check; catatan di `docs/10`.

