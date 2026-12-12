# 0008: Server MCP untuk draf artikel dari AI

- Status: **Accepted** (pemilik produk, 2026-12-12, dengan koreksi: halaman publik tidak boleh menunjukkan bahwa artikel dibuat AI; `laravel/mcp` v1.4.0 dan `laravel/sanctum` v4.5.0 dipasang pemilik produk). Task RTD-072
- Tanggal / owner: 2026-12-12 / Claude Code

## Context
Pemilik produk ingin artikel RakitIde bisa diisi oleh AI (Claude, ChatGPT, Gemini). Sekarang artikel hanya bisa dibuat lewat panel `/admin`. Tanpa jalur resmi, cara yang tersisa adalah menyalin teks dari chat AI ke editor secara manual.

Risikonya: konten AI massal yang tipis dapat dianggap spam oleh mesin pencari (*scaled content abuse*), AI bisa mengarang fakta atau klaim produk, dan token yang bocor bisa dipakai menulis ke situs. Karena itu AI butuh jalur yang dibatasi, mengikuti standar konten yang sama, dan tetap melewati review manusia.

## Decision
1. **Protokol: MCP (Model Context Protocol)** lewat paket resmi `laravel/mcp` (MIT). MCP didukung Claude (Code, Desktop, claude.ai), ChatGPT (connector), Gemini CLI, Cursor, dan klien lain, jadi satu server bisa dipakai semua AI tanpa kunci API AI di server RakitIde.
2. **Endpoint** `POST /mcp/konten` didaftarkan di `routes/ai.php` dengan `throttle` khusus. Server `App\Mcp\Servers\ContentServer` dengan:
   - **Instruksi server** = isi `docs/15-CONTENT-STANDARD.md` (dibaca AI saat terhubung), plus resource `rakitide://standar-konten` dan prompt `tulis_artikel` (argumen: topik, kategori, target pembaca).
   - **Tool baca:** `list_categories`, `search_articles` (judul, slug, status, ringkasan; untuk mencegah duplikat), `get_article` (hanya draf milik token itu atau artikel terbit), `list_products` (nama, slug, ringkasan; untuk tautan internal yang benar).
   - **Tool tulis:** `create_article_draft`, `update_article_draft` (hanya draf yang dibuat lewat MCP oleh user yang sama dan belum pernah terbit), `upload_image` (lewat `ImageUploader` yang sama dengan admin).
   - **Tidak ada** tool untuk menerbitkan, menghapus, menjadwalkan, atau menyentuh produk, order, lisensi, user, dan pengaturan.
3. **Validasi:** tool tulis memakai aturan `ArticleRequest` yang sudah ada ditambah aturan bertanda **[cek otomatis]** di `docs/15` (panjang judul/ringkasan/meta description, kategori wajib, minimal 300 kata, tanpa H1, level heading berurutan, tanpa HTML mentah, alt text gambar, minimal satu tautan internal). Pelanggaran dikembalikan sebagai pesan error yang bisa diperbaiki AI. `status` selalu `draft`, `published_at` selalu kosong, apa pun isi permintaan.
4. **Autentikasi tahap 1: token bearer Laravel Sanctum** (`laravel/sanctum`, MIT, paket resmi). Staf (admin/editor) membuat token sendiri di halaman `/admin/akun/token-ai`: nama token, masa berlaku (maks 90 hari), ability tunggal `content:draft`. Token ditampilkan sekali, bisa dicabut. Middleware memastikan pemilik token masih staf aktif. Cocok untuk Claude Code, Claude Desktop, Gemini CLI, Cursor, dan otomasi (n8n, skrip).
5. **Autentikasi tahap 2 (opsional, keputusan terpisah):** OAuth 2.1 lewat Laravel Passport (`Mcp::oauthRoutes`) agar bisa ditambahkan sebagai connector di claude.ai web dan ChatGPT tanpa menempel token. Tidak dikerjakan di RTD-072.
6. **Jejak (hanya admin):** kolom baru `articles.source` (`manual` | `mcp`, default `manual`) dan `articles.source_client` (nama token), terlihat dan bisa difilter di `/admin/articles`. Setiap tool tulis mencatat `AuditLog::record('article.mcp_created' | 'article.mcp_updated', ...)` atas nama pemilik token. Penerbitan tetap lewat panel admin dan mengikuti checklist review di `docs/15` bagian 5.
7. **Tanpa penanda AI di halaman publik** (koreksi pemilik produk): `source`/`source_client` tidak pernah masuk prop, HTML, meta, atau structured data halaman publik. Penulis yang tampil adalah staf pemilik token, yang juga bertanggung jawab atas review sebelum terbit. Diuji di `ContentServerTest`.

## Alternatives considered
- **REST API + token saja:** sederhana dan cocok untuk otomasi, tetapi AI chat tidak tahu cara memakainya tanpa konfigurasi manual, dan standar konten tidak ikut terkirim. MCP memakai logika yang sama dan bisa ditambah endpoint REST nanti bila perlu.
- **Tombol "Tulis dengan AI" di editor admin (panggil API OpenAI/Anthropic/Gemini dari server):** paling nyaman, tetapi terikat satu penyedia, butuh kunci API dan biaya per pemakaian, dan menambah SDK. Bisa menyusul tanpa mengubah keputusan ini.
- **Token buatan sendiri tanpa Sanctum:** menghindari satu dependency, tetapi harus membuat ulang hashing, ability, kedaluwarsa, dan pencabutan yang sudah disediakan Sanctum.
- **Langsung OAuth (Passport):** mendukung semua klien, tetapi lebih berat (tabel OAuth, kunci, layar persetujuan). Ditunda ke tahap 2.

## Consequences
- Dua dependency baru: `laravel/mcp` dan `laravel/sanctum` (keduanya MIT, first-party Laravel). Migration baru: `personal_access_tokens` (Sanctum) dan kolom `articles.source`, `articles.source_client`.
- Endpoint publik baru yang bisa menulis ke database: dilindungi token berabilitas sempit, rate limit, validasi ketat, dan audit log. Kebocoran token terburuk hanya menghasilkan draf yang tidak tampil publik.
- Dokumentasi yang ikut berubah saat implementasi: `docs/04` (endpoint), `docs/03` (tabel/kolom), `docs/06` (token), `docs/14` (env rate limit bila ada), `docs/10` (catatan deploy).
- Kualitas konten tetap bergantung pada review editor; server hanya menolak pelanggaran yang bisa diukur.
- Klien claude.ai web dan ChatGPT belum bisa terhubung sampai tahap 2 (OAuth).
