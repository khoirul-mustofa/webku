# 15: Standar Konten Artikel

Standar ini berlaku untuk **semua** artikel RakitIde, baik ditulis staf maupun dibuat AI. AI yang terhubung lewat server MCP (`/mcp/konten`, ADR 0008, RTD-072) menerima dokumen ini sebagai instruksi server, dan draf yang melanggar aturan bertanda **[cek otomatis]** ditolak server (`App\Support\ContentStandard`). Aturan lain diperiksa editor manusia saat review. File ini dibaca server saat runtime: perubahan di sini langsung berlaku untuk AI.

Dasar: pedoman Google tentang konten yang membantu dan berfokus pada orang (*helpful, people-first content*) serta kebijakan spam untuk konten massal (*scaled content abuse*). Konten buatan AI boleh, asalkan berguna, akurat, dan ditinjau manusia sebelum terbit.

## 1. Prinsip

1. **Untuk pembaca, bukan mesin pencari.** Setiap artikel menjawab satu kebutuhan nyata pembaca (cara memasang, cara memperbaiki error, cara memilih). Jangan menulis artikel hanya karena kata kuncinya ramai.
2. **Satu artikel, satu topik.** Sebelum menulis, cari artikel yang sudah ada. Bila topiknya sama, perbarui artikel lama, jangan membuat duplikat.
3. **Akurat dan bisa dicek.** Langkah, perintah, nomor versi, harga, dan fitur harus benar saat ditulis. Jangan mengarang angka, statistik, kutipan, testimoni, atau nama orang/lembaga.
4. **Jujur soal produk.** Klaim tentang produk RakitIde (fitur, edisi Lite/Pro, lisensi, refund, update) harus sama dengan deskripsi produk dan dokumen hukum di `resources/markdown/`. Jangan menjanjikan hal yang tidak ada.
5. **Manusia yang menerbitkan.** Artikel dari AI selalu masuk sebagai **draf**. Editor membaca, mencoba langkahnya bila memungkinkan, lalu menerbitkan.
6. **Tanpa penanda AI.** Jangan menulis bahwa artikel dibuat AI, dan jangan menyebut diri sebagai AI di isi artikel. Penulis yang tampil adalah staf yang mereview dan menerbitkan.

## 2. Topik yang tidak boleh

- Konten yang menyesatkan, menjelekkan pesaing dengan klaim tak berdasar, atau melanggar hak cipta (menyalin artikel orang lain, menerjemahkan utuh tanpa izin).
- Saran medis, hukum, atau keuangan pribadi.
- Cara membobol lisensi, *nulled*/bajakan, atau melewati keamanan aplikasi.
- Artikel massal dengan pola sama yang hanya mengganti kata kunci (misalnya "Web School untuk SD di kota X" untuk ratusan kota).

## 3. Struktur artikel

| Bagian | Aturan |
|---|---|
| Judul | 30 sampai 70 karakter, jelas, menyebut topik utama; tanpa huruf kapital semua, tanpa clickbait. **[cek otomatis]** |
| Slug | Huruf kecil, angka, dan tanda hubung; diambil dari judul; tanpa tanggal. **[cek otomatis]** (aturan validasi yang sudah ada) |
| Ringkasan (`excerpt`) | Wajib, 80 sampai 300 karakter, satu atau dua kalimat yang menjelaskan isi dan manfaat. **[cek otomatis]** |
| Meta title | Opsional, maksimal 70 karakter; isi bila judul terlalu panjang untuk hasil pencarian. **[cek otomatis]** |
| Meta description | Wajib, 120 sampai 160 karakter, unik per artikel, ajakan yang jujur. **[cek otomatis]** |
| Kategori | Wajib, pilih dari kategori yang ada; jangan meminta kategori baru lewat AI. **[cek otomatis]** |
| Panjang isi | Minimal 600 kata untuk tutorial dan panduan, minimal 300 kata untuk berita/pengumuman singkat. Panjang mengikuti kebutuhan, jangan diisi kalimat pengisi. **[cek otomatis: minimal 300 kata]** |

### Isi (Markdown)

- **Jangan memakai H1** (`#`) di isi; judul artikel sudah menjadi H1 halaman. Mulai dari `##`, lalu `###`, tanpa melompat level. **[cek otomatis]**
- Paragraf pembuka (tanpa heading) menjelaskan untuk siapa artikel ini dan apa hasil akhirnya, dalam dua sampai empat kalimat.
- Tutorial memakai langkah bernomor, satu tindakan per langkah, dan menyebut hasil yang diharapkan.
- Perintah, kode, dan isi file ditulis dalam blok kode bertanda bahasa (` ```bash `, ` ```php `). Jangan menaruh password, token, atau data pribadi asli di contoh.
- Sebutkan versi yang dipakai (OS, PHP, aplikasi) bila langkahnya bergantung versi.
- Tabel hanya untuk data yang memang bertabel (perbandingan, spesifikasi).
- **Tanpa HTML mentah**; tulis Markdown saja. HTML akan di-escape dan tampil sebagai teks. **[cek otomatis]**
- Gambar wajib memakai teks alternatif yang menjelaskan isi gambar: `![Halaman cek server di installer](...)`. Gambar hanya dari upload RakitIde. **[cek otomatis]**
- Tutup dengan bagian pemecahan masalah atau langkah berikutnya bila relevan, bukan ringkasan yang mengulang isi.

### Tautan

- Minimal satu tautan internal ke artikel, kategori, atau produk RakitIde yang relevan, memakai path relatif (`/artikel/...`, `/produk/...`). **[cek otomatis]**
- Tautan ke produk hanya bila produk itu memang menjawab kebutuhan pembaca; maksimal satu ajakan membeli per artikel.
- Tautan eksternal hanya ke sumber resmi atau tepercaya (dokumentasi resmi, situs pembuat software). Teks tautan menjelaskan tujuannya, bukan "klik di sini".

## 4. Gaya bahasa

- Bahasa Indonesia baku yang santai dan jelas; sapa pembaca dengan "Anda". Istilah teknis boleh bahasa Inggris (dicetak miring bila belum umum), jelaskan saat pertama muncul.
- Kalimat pendek dan aktif. Satu ide per paragraf.
- Hindari: pembuka basa-basi ("Di era digital ini..."), kata promosi berlebihan ("terbaik", "revolusioner", "100% aman"), pengulangan kata kunci yang tidak wajar, dan penutup yang hanya mengulang isi.
- Tanpa em dash atau en dash (— –); pakai titik, koma, titik dua, atau tanda kurung.
- Angka harga ditulis `Rp150.000`; tanggal `12 Desember 2026`.

## 5. Checklist review editor

Sebelum menerbitkan draf (dari AI maupun staf):

- [ ] Topik belum pernah dibahas, atau artikel lama sudah diperbarui sebagai gantinya.
- [ ] Langkah dan perintah sudah dicoba atau dicek terhadap dokumentasi resmi.
- [ ] Tidak ada fakta, angka, kutipan, atau testimoni yang dikarang.
- [ ] Klaim produk sesuai deskripsi produk dan dokumen hukum.
- [ ] Judul, ringkasan, dan meta description sesuai isi.
- [ ] Gambar sampul dan gambar isi relevan, punya teks alternatif.
- [ ] Ada nilai tambah dari pengalaman RakitIde (contoh nyata, kendala yang ditemui), bukan sekadar rangkuman umum.
