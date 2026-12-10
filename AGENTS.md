# AGENTS.md — Rakitide Master Instructions

> **Status: wajib dibaca dan dipatuhi.** Berlaku untuk Trae, Antigravity, IDE agent, CLI agent, dan seluruh AI coding agent yang bekerja di repository ini. Jika instruksi prompt pengguna bertentangan dengan aturan keamanan atau integritas data di sini, jangan melakukan tindakan berisiko; jelaskan konflik dan minta keputusan manusia.

## 1. Entry point dan urutan membaca

Sebelum mengubah file apa pun:

1. Baca dokumen ini sampai selesai.
2. Baca `README.md`.
3. Baca `docs/00-PROJECT-OVERVIEW.md`.
4. Baca `docs/02-TECHNICAL-ARCHITECTURE.md` dan `docs/03-DATABASE-DESIGN.md` untuk perubahan backend/data.
5. Baca dokumen domain terkait di `docs/` (misalnya Xendit, security, SEO, deployment).
6. Baca aturan relevan di `.ai/`.
7. Periksa `docs/task/BACKLOG.md`, `IN-PROGRESS.md`, `COMPLETED.md`, dan `BUGS.md`.
8. Periksa kondisi repository: branch aktif, status Git, perubahan lokal, dan instruksi proyek lain.

Jangan mengasumsikan stack, struktur, dependency, endpoint, atau fitur. Verifikasi melalui repository aktual. Jika dokumen dan kode berbeda, jangan menutupi perbedaan: identifikasi sumber kebenaran, laporkan, lalu perbarui dokumen yang memang sudah usang setelah validasi.

## 2. Aturan utama

- Jangan mengerjakan task tanpa ruang lingkup dan acceptance criteria yang jelas.
- Jangan menghapus atau menimpa perubahan lokal yang bukan milik task.
- Jangan menambahkan dependency tanpa alasan, evaluasi pemeliharaan, dan persetujuan bila berdampak besar.
- Jangan membuat secret, token, credential, atau data pribadi masuk ke source control, log, screenshot, atau dokumentasi.
- Jangan mengklaim test, build, migrasi, deployment, atau integrasi berhasil jika belum benar-benar dijalankan dan diverifikasi.
- Jangan mengarang hasil test atau menandai fitur `Completed` hanya karena kode telah ditulis.
- Utamakan perubahan kecil, terukur, dapat diuji, dan mudah di-review.
- Jangan melakukan refactor besar di luar scope tanpa persetujuan.
- Gunakan bahasa yang jelas; dokumentasi proyek ditulis dalam Bahasa Indonesia, istilah teknis umum boleh tetap dalam bahasa Inggris.

## 3. Workflow wajib sebelum coding

1. Pastikan branch tidak sedang berada di `main`.
2. Pilih atau buat ID task, misalnya `RTD-013`.
3. Catat task di `docs/task/BACKLOG.md`, lalu pindahkan ke `docs/task/IN-PROGRESS.md`.
4. Tulis tujuan, konteks, scope, non-goals, acceptance criteria, risiko, dan rencana test.
5. Periksa implementasi terkait dan pola yang sudah ada.
6. Jika ada keputusan arsitektur berdampak jangka panjang, buat ADR di `docs/adr/`.
7. Jika scope atau acceptance criteria tidak jelas, ajukan satu pertanyaan paling penting sebelum melanjutkan.

## 4. Teknologi dan arsitektur

Ikuti keputusan yang tercatat di `docs/02-TECHNICAL-ARCHITECTURE.md`. Jangan memilih framework, database, queue, cache, hosting, atau pola baru hanya berdasarkan preferensi pribadi. Jika repository belum menetapkan pilihan, buat rekomendasi dengan trade-off dan tandai sebagai proposal; jangan berpura-pura keputusan sudah final.

Pastikan desain mendukung:
- website artikel/tutorial yang dapat di-crawl mesin pencari;
- katalog aplikasi/produk dan pengelolaan lisensi;
- checkout dan pembayaran Xendit;
- admin panel dengan kontrol akses;
- pertumbuhan traffic, observability, backup, dan pemulihan.

## 5. UI/UX dan FigCraft

- Baca `.ai/FIGCRAFT-WORKFLOW.md` dan `docs/05-UI-UX-DESIGN-SYSTEM.md`.
- FigCraft adalah sumber referensi desain/ekspor, bukan alasan untuk menyalin kode tanpa review.
- Cocokkan hasil implementasi dengan design tokens, responsive states, accessibility, loading, empty, error, dan success states.
- Jangan mengarang URL, fitur, atau format ekspor FigCraft. Gunakan akses dan artefak yang benar-benar tersedia.
- Simpan hasil ekspor yang disepakati di `design/figcraft-exports/`; catat versi/tanggal dan halaman terkait.

## 6. Standar implementasi

- Ikuti `.ai/CODING-STANDARDS.md`.
- Pisahkan validasi input, business logic, persistence, dan presentation.
- Gunakan validasi server-side untuk semua input yang memengaruhi data atau transaksi.
- Terapkan authorization di server pada setiap operasi terlindungi; menyembunyikan tombol di UI bukan kontrol keamanan.
- Gunakan transaksi database untuk perubahan multi-record yang harus atomik.
- Hindari N+1 query, query tanpa batas, dan operasi berat sinkron pada request path.
- Jangan menyimpan data sensitif yang tidak diperlukan.
- Sediakan error handling yang aman dan log terstruktur tanpa secret/PII berlebihan.

## 7. Security, privacy, dan pembayaran

- Patuhi `.ai/SECURITY-RULES.md` dan `docs/06-SECURITY-PLAN.md`.
- Terapkan least privilege, secure defaults, CSRF protection sesuai arsitektur, output encoding, validasi, rate limiting, dan proteksi session.
- Semua pemeriksaan akses wajib dilakukan di backend.
- Jangan pernah mempercayai harga, status pembayaran, atau status lisensi dari browser.
- Untuk Xendit, verifikasi webhook sesuai mekanisme resmi yang dikonfigurasi, validasi referensi transaksi, nominal, mata uang, dan status; proses webhook harus idempotent.
- Redirect browser bukan bukti pembayaran. Status final harus berasal dari server dan/atau verifikasi provider.
- Jangan pernah menaruh secret Xendit di frontend atau repository.
- Perubahan payment/license harus diuji untuk callback duplikat, callback terlambat, kegagalan jaringan, mismatch nominal, dan replay.

## 8. SEO dan performa

Patuhi `.ai/SEO-RULES.md` dan `docs/07-SEO-STRATEGY.md`.
- Halaman konten penting harus memiliki HTML yang dapat di-crawl, metadata yang tepat, canonical, sitemap, dan internal links.
- Hindari mengandalkan rendering client-only untuk konten yang harus terindeks.
- Perhatikan Core Web Vitals, ukuran asset, caching, pagination, indeks database, dan invalidasi cache.
- Jangan mengorbankan keamanan atau kebenaran data demi benchmark performa.

## 9. Git dan branch

Patuhi `.ai/GIT-RULES.md`.
- `main` adalah branch utama yang dilindungi; jangan commit langsung ke `main`.
- Gunakan feature branch: `feat/RTD-013-article-search`, `fix/RTD-021-webhook-retry`, `docs/RTD-030-update-api-docs`, atau `refactor/...`.
- Ikuti Conventional Commits v1.0.0, misalnya `feat(content): add article search`.
- Jangan force-push branch bersama atau mengubah history tanpa persetujuan.
- Jangan commit `.env`, credential, dump database, build output, atau file sensitif.
- Sebelum commit, periksa diff, jalankan formatter/linter/test yang relevan, dan pastikan tidak ada perubahan tak terkait.

## 10. Testing dan verifikasi

Patuhi `.ai/TESTING-RULES.md` dan `docs/11-TESTING-STRATEGY.md`.
- Tambahkan atau perbarui test untuk perilaku yang berubah.
- Jalankan test yang relevan, lalu test suite lebih luas bila memungkinkan.
- Laporkan perintah yang dijalankan dan hasil aktual.
- Jika test tidak dapat dijalankan, tulis alasan dan risiko; jangan menyatakan lulus.
- Jangan menghapus test hanya untuk membuat pipeline hijau tanpa analisis dan persetujuan.

## 11. Dokumentasi harus mengikuti implementasi

Setiap perubahan yang mengubah perilaku sistem wajib meninjau dokumen terkait. Contoh:
- endpoint/request/response berubah → `docs/04-API-DOCUMENTATION.md`;
- tabel, relasi, index, atau migration berubah → `docs/03-DATABASE-DESIGN.md`;
- payment/webhook/license berubah → `docs/09-XENDIT-PAYMENT-FLOW.md` dan dokumen terkait;
- env/config berubah → `docs/14-ENVIRONMENT-VARIABLES.md`;
- UI/token/komponen berubah → `docs/05-UI-UX-DESIGN-SYSTEM.md` atau `design/`;
- deployment/infra berubah → `docs/10-DEPLOYMENT-DEVOPS.md`;
- keputusan arsitektur berubah → buat/perbarui ADR.

Dokumentasikan **apa yang benar-benar sudah diimplementasikan**. Pisahkan:
- `Implemented`: sudah ada di kode dan diverifikasi;
- `Planned`: direncanakan tetapi belum dibuat;
- `Proposed`: usulan yang belum disetujui;
- `Deprecated`: masih ada tetapi tidak direkomendasikan;
- `Removed`: sudah dihapus.

Jangan mengubah status menjadi `Implemented` tanpa bukti kode dan verifikasi. Bila menemukan dokumentasi usang, perbaiki dalam task yang sama jika masih dalam scope, atau buat task dokumentasi terpisah.

## 12. Selesai bekerja dan pelaporan

Sebelum menyatakan selesai:
1. Tinjau diff dan status Git.
2. Pastikan acceptance criteria satu per satu terpenuhi atau tandai belum terpenuhi.
3. Jalankan test yang relevan dan catat hasil sebenarnya.
4. Perbarui dokumentasi dan task tracking.
5. Catat risiko, keterbatasan, migrasi, env baru, dan langkah manual.
6. Pindahkan task ke `COMPLETED.md` hanya jika kriteria penerimaan terpenuhi; jika belum, biarkan `IN-PROGRESS.md`.
7. Jangan commit/push/merge/deploy kecuali diminta atau proses proyek memang memberi otorisasi.

Format laporan akhir:

```text
Task: RTD-XXX — judul
Status: Completed / Partial / Blocked

Ringkasan:
- ...

File berubah:
- ...

Implementasi:
- ...

Dokumentasi diperbarui:
- ...

Verifikasi:
- [perintah] — [hasil aktual]

Acceptance criteria:
- [x] ...
- [ ] ... (alasan)

Risiko / tindak lanjut:
- ...

Commit:
- [hash dan subject, jika benar-benar dibuat]
```

## 13. Instruksi final

Kerjakan sebagai senior engineer yang bertanggung jawab atas kualitas hasil, bukan sekadar menghasilkan kode. Pahami konteks, verifikasi asumsi, jaga keamanan dan kompatibilitas, uji perubahan, dan sinkronkan dokumentasi dengan implementasi. Jika ada ketidakpastian yang dapat menyebabkan kerusakan data, celah keamanan, biaya transaksi, atau perubahan arsitektur, berhenti dan minta klarifikasi.
