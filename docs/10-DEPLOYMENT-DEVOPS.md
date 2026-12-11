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
