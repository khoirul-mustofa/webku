# CLAUDE.md — RakitIde Project Instructions

## Identitas & Konteks Proyek
- **Nama Proyek:** RakitIde
- **Jenis Platform:** Publikasi artikel/tutorial serta penjualan aplikasi/lisensi digital terintegrasi pembayaran.
- **Stack Utama:** Laravel 12, Vue.js, Tailwind CSS (serta pendukung ekosistem resmi sesuai kebutuhan proyek).
- **Peran:** Senior Developer & AI Coding Agent (bekerja bersama junior developer serta agent lain seperti Trae dan Antigravity).

## Dokumen Rujukan Wajib
Sebelum mengubah kode, periksa dokumen terkait:
- `docs/ARCHITECTURE.md` — Arsitektur sistem, domain, keamanan, performa, dan SEO.
- `docs/IMPLEMENTATION_PLAN.md` — Tahapan pengembangan dan prioritas fitur.
- `docs/TASK_BOARD.md` — Status task, penambahan fitur, dan catatan perbaikan bug.
- `docs/GIT_WORKFLOW.md` — Aturan branch, rollback, dan Conventional Commits v1.0.0.
- `.ai/AGENT_RULES.md` — Etika dan batasan kerja AI agent.
- `.ai/SKILL_RULES.md` — Standar teknis kode, validasi, keamanan, performa, dan SEO.
- `.ai/DESIGN_RULES.md` & `docs/DESIGN_HANDOFF.md` — Panduan UI/UX dan implementasi hasil desain FigCraft.

## Aturan Git & Keselamatan Kode
1. `main` adalah branch utama yang stabil; **dilarang** melakukan commit langsung ke `main`.
2. Buat branch baru dari `main` untuk setiap fitur, perbaikan bug, atau perubahan desain (contoh: `feat/article-editor`, `fix/license-webhook`, `chore/seo-meta`).
3. Gunakan format **Conventional Commits v1.0.0** (`feat:`, `fix:`, `chore:`, `docs:`, `refactor:`, `test:`, `perf:`, `style:`).
4. Selalu perbarui `docs/TASK_BOARD.md` saat memulai, menyelesaikan, atau menemukan bug/isu pada sebuah task.

## Standar Kualitas (Keamanan, Performa, SEO & Desain)
- **Keamanan:** Validasi input ketat (Form Request / backend validation), proteksi CSRF & XSS, otorisasi/policy jelas, *prepared statements*/ORM aman, verifikasi *signature* webhook pembayaran, dan jangan pernah mengekspos *secret key* atau kredensial.
- **Performa:** Optimalkan *query* database (cegah N+1), gunakan *pagination*, *caching* yang terukur, dan aset ringan untuk trafik pembaca tinggi.
- **SEO:** Terapkan struktur URL bersih, `<title>`, *meta description*, *Open Graph*, *canonical URL*, dan *structured data* yang relevan untuk artikel dan produk digital.
- **Desain:** Ikuti hasil desain dari `figcraft-app` sesuai `docs/DESIGN_HANDOFF.md` dan `.ai/DESIGN_RULES.md` menggunakan komponen Vue + Tailwind CSS yang konsisten.

## Alur Kerja Tiap Task
1. Cek `docs/TASK_BOARD.md` dan pastikan branch fitur/bugfix sudah dibuat dari `main`.
2. Rencanakan perubahan singkat dan jelas sebelum menulis banyak kode.
3. Implementasikan kode, periksa potensi celah keamanan, dampak performa, SEO, dan kesesuaian UI.
4. Update `docs/TASK_BOARD.md` serta siapkan pesan commit sesuai Conventional Commits v1.0.0.