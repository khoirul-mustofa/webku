# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Konteks Proyek
- **Nama:** RakitIde — platform artikel/tutorial, katalog & penjualan aplikasi/lisensi digital, pembayaran via **Xendit**.
- **Bekerja bersama:** junior developer dan agent lain (Trae, Antigravity, OpenCode). Dokumentasi ditulis dalam Bahasa Indonesia; istilah teknis boleh bahasa Inggris.
- **Keadaan repo saat ini:** masih skeleton Laravel 12 (hanya model `User`, route `welcome`, migration default). Belum ada domain content/catalog/order/payment/license. Stack final belum dikunci — task `RTD-002` (penetapan stack via ADR) masih di backlog.
- **Stack terpasang:** PHP ^8.2, Laravel 12, PHPUnit 11, Laravel Pint, Vite 6, Tailwind CSS v4 (via `@tailwindcss/vite`, tanpa `tailwind.config.js`). **Vue.js direncanakan tetapi belum terpasang** — jangan berasumsi ada komponen/setup Vue; tambahkan hanya bila task memintanya.
- **Default lokal (`.env.example`):** `DB_CONNECTION=sqlite`; session, cache, dan queue memakai driver `database`.

## Perintah
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate && php artisan migrate

composer run dev            # server + queue:listen + pail (log) + vite sekaligus
npm run dev                 # vite saja
npm run build               # build aset produksi

php artisan test                                  # seluruh test
php artisan test --testsuite=Feature              # satu suite (Unit / Feature)
php artisan test --filter=NamaTest                # satu kelas/method test
php artisan test tests/Feature/ExampleTest.php    # satu file

vendor/bin/pint             # format kode PHP
vendor/bin/pint --test      # cek format tanpa mengubah
```
Catatan:
- PHP lokal berasal dari Laravel Herd (`~/.config/herd/bin/php.bat`); jalankan perintah `php`/`composer`/`vendor/bin/*` lewat PowerShell — di Git Bash `php` tidak ditemukan.
- `vendor/bin/pint --test` saat ini masih gagal pada beberapa file bawaan skeleton (lihat `RTD-006` di backlog); jangan perbaiki di luar task tersebut.
- Di `phpunit.xml` baris `DB_CONNECTION=sqlite` / `:memory:` masih dikomentari, sehingga test memakai database dari `.env`.

## Dokumen Rujukan
Baca yang relevan sebelum mengubah kode (nama file persis):
- `docs/00-PROJECT-OVERVIEW.md` … `docs/14-ENVIRONMENT-VARIABLES.md` — overview, PRD, arsitektur (`02`), database (`03`), API (`04`), UI/UX (`05`), security (`06`), SEO (`07`), performa (`08`), alur Xendit (`09`), deployment (`10`), testing (`11`), roadmap (`12`), Definition of Done (`13`), env (`14`).
- `docs/adr/` — Architecture Decision Records (`0001-short-title.md`, status Proposed/Accepted/Superseded/Rejected).
- `docs/task/` — `BACKLOG.md`, `IN-PROGRESS.md`, `COMPLETED.md`, `BUGS.md` (alur di `docs/task/README.md`).
- `.ai/` — `RULES.md`, `WORKFLOW.md`, `CODING-STANDARDS.md`, `SECURITY-RULES.md`, `SEO-RULES.md`, `TESTING-RULES.md`, `GIT-RULES.md`, `DESIGN-RULES.md`, `FIGCRAFT-WORKFLOW.md`, serta checklist di `.ai/skills/`.
- `design/design-system.md` (token & komponen) dan `design/figcraft-exports/` (ekspor FigCraft; catat metadata ekspor di `design/README.md`). MCP `figcraft-app` dikonfigurasi di `opencode.json`.

## Alur Kerja Task
1. Jangan bekerja di `main`. Buat branch dari `main` bertaut ID task: `feat/RTD-xxx-slug`, `fix/…`, `docs/…`, `refactor/…`, `chore/…`.
2. Ambil/buat ID task unik `RTD-xxx` (jangan daur ulang ID). Catat di `BACKLOG.md`, pindahkan ke `IN-PROGRESS.md` beserta branch, scope, non-goals, dan acceptance criteria. Bug dicatat di `BUGS.md`.
3. Keputusan berdampak jangka panjang (stack, auth, queue, cache, hosting, dependency besar) → buat ADR berstatus `Proposed`; jangan diperlakukan final sebelum disetujui.
4. Implementasi kecil dan terukur; jalankan Pint dan test yang relevan. Laporkan perintah dan hasil aktual — jangan klaim lulus bila tidak dijalankan.
5. Pindahkan ke `COMPLETED.md` hanya jika Definition of Done (`docs/13`) terpenuhi.
6. Commit dengan Conventional Commits v1.0.0, idealnya ber-scope: `feat(content): add article search`. Jangan commit/push/merge kecuali diminta.

## Sinkronisasi Dokumentasi
Dokumen menjelaskan yang **benar-benar sudah ada**; tandai lainnya `Planned` / `Proposed` / `Deprecated` / `Removed`. Saat perilaku berubah, perbarui:
- endpoint → `docs/04-API-DOCUMENTATION.md`
- tabel/relasi/index/migration → `docs/03-DATABASE-DESIGN.md`
- payment/webhook/license → `docs/09-XENDIT-PAYMENT-FLOW.md`
- env/config → `docs/14-ENVIRONMENT-VARIABLES.md` (dan `.env.example`, tanpa nilai rahasia)
- UI/token/komponen → `docs/05-UI-UX-DESIGN-SYSTEM.md` atau `design/`
- deployment/infra → `docs/10-DEPLOYMENT-DEVOPS.md`

## Arsitektur Target (dari `docs/02` & `docs/09`)
- Domain dipisah: content, identity, catalog, order, payment, license, administration. Controller tipis; validasi (Form Request), business logic (service/domain), dan persistence terpisah.
- Backend adalah sumber kebenaran untuk harga, order, status pembayaran, dan lisensi — tidak pernah dari browser.
- **Xendit:** backend menghitung nominal dari database dan membuat order ber-reference unik → payment request dibuat server-side → webhook masuk ke endpoint khusus, diverifikasi sesuai mekanisme resmi, dicocokkan reference/amount/currency/status, diproses **idempotent** dalam transaksi DB → order `paid` dan lisensi terbit hanya setelah verifikasi. Redirect sukses bukan bukti bayar. Wajib diuji: webhook invalid, duplikat, retry, out-of-order/terlambat, mismatch nominal/mata uang, replay.
- **SEO:** konten artikel/produk harus berupa HTML yang dapat di-crawl (jangan client-only rendering), dengan title, meta description, canonical, Open Graph, structured data yang sesuai, sitemap; checkout/admin/private di-noindex. Perubahan URL wajib mempertimbangkan redirect.
- **Performa:** cegah N+1, pagination dan batas ukuran list, pekerjaan berat ke queue, caching berbasis metrik dengan invalidasi jelas.
- **UI:** ikuti token di `design/design-system.md`; mobile-first; sediakan state loading/empty/error/success/disabled/focus; aksesibel. Ekspor FigCraft adalah referensi, jangan disalin tanpa review.
