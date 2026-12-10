# Completed

Tambahkan task hanya setelah Definition of Done terpenuhi dan verifikasi benar-benar dilakukan.

## RTD-005 — Perbarui CLAUDE.md agar sesuai repository

- Owner/agent: Claude Code
- Branch: `docs/RTD-005-claude-md`
- Tanggal selesai: 2026-12-10
- Scope: tulis ulang `CLAUDE.md` dengan rujukan dokumen yang benar, perintah pengembangan, keadaan stack aktual, alur task, dan ringkasan arsitektur target.
- Non-goals: mengubah `AGENTS.md`, kode aplikasi, atau format kode skeleton.
- File berubah: `CLAUDE.md`, `docs/task/BACKLOG.md`, `docs/task/COMPLETED.md`.

Acceptance criteria:
- [x] Semua path yang dirujuk `CLAUDE.md` benar-benar ada (diverifikasi dengan pengecekan file satu per satu).
- [x] Perintah test terdokumentasi dan berjalan: `php artisan test` — 2 passed (2 assertions).
- [x] Stack ditulis sesuai `composer.json`/`package.json` (Vue ditandai belum terpasang).

Verifikasi:
- `php artisan test` — PASS, 2 test.
- `vendor/bin/pint --test` — FAIL pada 4 file skeleton bawaan (sudah ada sebelum task ini); dicatat sebagai `RTD-006`.

Risiko / tindak lanjut:
- `RTD-006`: format Pint pada file skeleton.
- `CLAUDE.md` dan `AGENTS.md` sebagian tumpang tindih; jika `AGENTS.md` berubah, tinjau `CLAUDE.md`.

## RTD-006 — Rapikan format kode skeleton dengan Pint

- Owner/agent: Claude Code
- Branch: `chore/RTD-006-pint-format` (dibuat dari `docs/RTD-005-claude-md`; merge setelah RTD-005)
- Tanggal selesai: 2026-12-10
- Scope: jalankan `vendor/bin/pint` pada file bawaan skeleton.
- Non-goals: perubahan perilaku atau konfigurasi Pint.
- File berubah: `app/Models/User.php`, `bootstrap/providers.php`, `config/auth.php`, `database/factories/UserFactory.php` (hanya import/FQCN), `CLAUDE.md`, `docs/task/BACKLOG.md`, `docs/task/COMPLETED.md`.

Acceptance criteria:
- [x] `vendor/bin/pint --test` lulus.

Verifikasi:
- `vendor/bin/pint --test` — PASS.
- `php artisan test` — PASS, 2 test (2 assertions).
