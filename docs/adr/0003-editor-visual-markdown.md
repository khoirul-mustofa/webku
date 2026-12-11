# 0003: Editor visual untuk konten Markdown

- Status: **Accepted** (pemilik produk, 2026-12-11: "apapun editornya yang pasti MIT dan fiturnya lengkap"; paket dipasang oleh pemilik produk). Task RTD-039
- Tanggal / owner: 2026-12-11 / Claude Code (diusulkan untuk Khoirul Mustofa)

## Context
Isi artikel dan deskripsi produk disimpan sebagai Markdown dan dirender di server dengan `Str::markdown` (`html_input => escape`). Saat ini penulis mengisi `<textarea>` dan harus menghafal simbol Markdown (`##`, `**`, `-`, backtick). Pemilik produk meminta pengisian yang tidak teknis.

## Decision
1. Pakai **Tiptap v3** (MIT, berbasis ProseMirror, dukungan Vue 3 resmi) dengan ekstensi Markdown resminya. Semua paket MIT (dicek di registry npm), versi ^3.35:
   - `@tiptap/vue-3`, `@tiptap/starter-kit`, `@tiptap/markdown` (parser `marked`, mode GFM), `@tiptap/extensions` (placeholder, penghitung kata), `@tiptap/core`, `@tiptap/pm`;
   - `@tiptap/extension-table`, `@tiptap/extension-list` (daftar centang), `@tiptap/extension-image`, `@tiptap/extension-code-block-lowlight` + `lowlight` (pewarnaan sintaks).
   - Ekstensi Tiptap "Pro" (berbayar, lisensi non-MIT) tidak dipakai.
2. **Format penyimpanan tetap Markdown (GFM).** Server sudah merender GFM (`Str::markdown` memakai `GithubFlavoredMarkdownConverter`), jadi tabel, coret, dan daftar centang tampil di situs tanpa paket PHP baru; renderer dipusatkan di `App\Support\Markdown`. Editor memuat Markdown (`contentType: 'markdown'`) dan mengirim `editor.getMarkdown()` ke server. Database, validasi, render server, SEO, dan perlindungan XSS tidak berubah.
3. Komponen tunggal `resources/js/Components/Admin/MarkdownEditor.vue` (v-model string Markdown) dipakai untuk isi artikel dan deskripsi produk.
   - Toolbar: judul H2/H3/H4, tebal, miring, coret, kode inline, tautan (panel URL, hanya http/https/mailto), daftar berbutir/bernomor/centang, kutipan, blok kode dengan pilihan bahasa, tabel (tambah/hapus baris dan kolom), gambar via URL (deskripsi wajib), garis pemisah, undo/redo, penghitung kata.
   - Pintasan keyboard bawaan (Ctrl+B, Ctrl+I, dst).
   - Hanya elemen yang punya padanan Markdown yang disediakan. Underline, warna, dan perataan teks tidak ada, karena akan hilang saat disimpan.
4. Tersedia tombol **"Mode Markdown"** untuk beralih ke textarea mentah. Gunanya untuk penulis mahir dan sebagai jalan keluar bila editor gagal dimuat.
5. Editor dibuat hanya di browser (`useEditor` berjalan saat `onMounted`). Saat SSR, halaman admin merender textarea biasa.

## Alternatives considered
- **Toolbar di atas textarea, tanpa dependency:** ringan, tetapi simbol Markdown tetap terlihat, jadi tidak memenuhi permintaan.
- **EasyMDE / SimpleMDE:** editor Markdown dengan toolbar, tetapi simbolnya tetap tampil dan tidak dirancang untuk Vue 3.
- **Milkdown (Crepe):** WYSIWYG Markdown-native dengan UI siap pakai, tetapi ekosistemnya lebih kecil dan tampilannya lebih sulit diselaraskan dengan design system.
- **Toast UI Editor:** WYSIWYG + Markdown, tetapi bundle besar dan pembungkus Vue 3 resminya tidak terawat.
- **Simpan HTML dari editor:** membuka risiko XSS dan memaksa sanitasi HTML di server. Ditolak; Markdown tetap menjadi sumber kebenaran.

## Consequences
- Chunk `MarkdownEditor` sekitar 730 kB (230 kB gzip), dimuat hanya di form artikel/produk. Bundle halaman publik tidak bertambah. Bisa dikecilkan dengan mendaftarkan bahasa lowlight satu per satu bila perlu.
- Pewarnaan sintaks baru ada di editor; halaman publik menampilkan blok kode tanpa warna (`Planned`).
- Serialisasi Markdown oleh Tiptap bisa sedikit menormalkan format tulisan lama (mis. `*` menjadi `-` untuk daftar, spasi baris). Isinya sama, tetapi diff audit log bisa menunjukkan perubahan pada simpan pertama.
- Gambar baru bisa disisipkan lewat URL; upload dari komputer ditangani RTD-035.
- Paket baru wajib ikut `npm audit` dan pembaruan dependency rutin.
