# In Progress

Sebelum mulai, pindahkan task dari `BACKLOG.md` ke file ini dan lengkapi owner/agent, branch, scope, acceptance criteria, serta rencana test.

## RTD-002 — Tetapkan stack dan arsitektur melalui ADR

- Owner/agent: Claude Code (draf), keputusan: pemilik produk
- Branch: `feat/RTD-007-public-pages` (ADR disertakan karena halaman publik bergantung pada keputusan rendering)
- Scope: keputusan stack dan pola rendering di `docs/adr/0001-stack-dan-rendering-halaman-publik.md`.
- Acceptance criteria:
  - [x] Stack dan alasan keputusan terdokumentasi
  - [x] Disetujui pemilik produk (2026-12-11): semua halaman/frontend memakai Vue.js rilis terbaru via Inertia + SSR → ADR `Accepted`
  - [ ] Dokumen deployment final (proses SSR di server) setelah hosting ditetapkan
- Status: keputusan diterima; dokumentasi diperbarui.

## RTD-031 — Upgrade Inertia.js ke v3

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11)
- Branch: `feat/RTD-007-public-pages` (perubahan RTD-007 belum di-commit; pisahkan ke `chore/RTD-031-inertia-v3` saat commit bila memungkinkan)
- Scope: `inertiajs/inertia-laravel` ^2 → ^3, `@inertiajs/vue3` ^2 → ^3, publish `config/inertia.php`, sesuaikan dokumentasi.
- Non-goals: upgrade Vite 6 → 8, `laravel-vite-plugin` 3, `@vitejs/plugin-vue` 6, plugin opsional `@inertiajs/vite` (SSR otomatis saat `npm run dev`) — butuh task terpisah.
- Acceptance criteria:
  - [x] Paket v3 terpasang (`inertiajs/inertia-laravel` v3.8.0, `@inertiajs/vue3` 3.11.0)
  - [x] `config/inertia.php` dipublish; `pages.paths` = `resources/js/Pages`
  - [x] `npm run build` (client + SSR) berhasil; `php artisan test` lulus (12 test)
  - [x] SSR merender HTML (`data-server-rendered`), hydration dan navigasi SPA berjalan tanpa error console
  - [ ] Review pemilik produk
- Status: menunggu review.
