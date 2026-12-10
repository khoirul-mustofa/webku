# Task Management

Task tracker adalah catatan operasional pekerjaan, bukan pengganti issue tracker jika tim memakai sistem eksternal.

## Alur
1. Catat task baru di `BACKLOG.md`.
2. Sebelum coding, pindahkan ke `IN-PROGRESS.md`, tetapkan owner/agent, branch, scope, dan acceptance criteria.
3. Setelah implementasi, catat file berubah, test aktual, dokumentasi, dan risiko.
4. Pindahkan ke `COMPLETED.md` hanya jika Definition of Done terpenuhi.
5. Bug yang ditemukan dicatat di `BUGS.md` dan ditautkan ke task perbaikan.

## Contoh task
- ID: RTD-013
- Judul: Article search
- Branch: `feat/RTD-013-article-search`
- Scope: pencarian artikel berdasarkan judul dan isi.
- Non-goals: rekomendasi personal.
- Acceptance criteria: hasil relevan, pagination, empty state, input tervalidasi, test tersedia.
- Dokumentasi: API dan SEO bila relevan.

Jangan menghapus histori task selesai. Gunakan ID unik dan jangan mendaur ulang ID.
