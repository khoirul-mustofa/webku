# Backlog

Task yang belum dikerjakan.

| ID | Task | Priority | Acceptance criteria / catatan |
|---|---|---|---|
| RTD-003 | Sitemap dan user flow | High | Halaman dan alur utama disetujui |
| RTD-004 | Design system dan prototipe | High | Token dan layar utama tersedia |
| RTD-045 | Refund manual 7 hari | Medium | Admin memproses refund, lisensi dicabut, tercatat di audit log (ADR 0004) |
| RTD-046 | Rekonsiliasi order tertunda | Medium | Command terjadwal menyinkronkan order `pending` yang lewat `expires_at` dari API Xendit (webhook hilang) |
| RTD-047 | API aktivasi lisensi | Medium | Aplikasi mengaktifkan/menonaktifkan perangkat dengan kunci lisensi; patuh `activation_limit`; rate limit; butuh keputusan format respons dan identitas perangkat (ADR baru) |
| RTD-048 | Pilihan payment gateway (Xendit atau Midtrans) | Low | Ditunda pemilik produk (2026-12-11). Pertanyaan terbuka: satu gateway aktif dipilih admin atau dipilih pembeli; kunci API di `.env` atau di panel admin. Butuh ADR sebelum dikerjakan |
| RTD-050 | SSR di hosting staging/production | High | Proses `inertia:start-ssr` berjalan stabil lewat CloudLinux Node.js App atau alternatif; health check; halaman publik terkirim sebagai HTML ter-render. Syarat sebelum production (SEO) |
| RTD-051 | Backup dan monitoring staging/production | Medium | Backup database + `storage/app/public` terjadwal dan pernah diuji restore; uptime check |
