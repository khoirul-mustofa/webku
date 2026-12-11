# 04 — API Documentation

Dokumen endpoint harus mencerminkan route/controller/schema yang benar-benar ada. Jangan mengisi endpoint hipotetis sebagai API aktif.

Untuk setiap endpoint dokumentasikan:
- Method dan path.
- Status: Implemented/Planned/Deprecated.
- Authentication dan permission.
- Request schema dan validation.
- Response schema dan contoh aman.
- Error codes.
- Rate limit, pagination, idempotency, dan side effects.

## Kelompok API yang direncanakan
Content, account, catalog, orders, payments, licenses, admin. Daftar endpoint aktual ditambahkan setelah route tersedia.

## Web routes publik (Implemented, RTD-007)
Halaman Vue via Inertia v3 (`Inertia::render`, di-SSR saat server SSR berjalan), tanpa autentikasi. Request biasa mengembalikan HTML; request dengan header `X-Inertia` mengembalikan JSON page object (komponen + props) untuk navigasi SPA — ini bukan API publik. `sitemap.xml` dan `robots.txt` bukan halaman Inertia. Belum ada endpoint JSON API.

| Method | Path | Name | Keterangan |
|---|---|---|---|
| GET | `/` | `home` | 3 artikel terbit terbaru + 3 produk aktif |
| GET | `/artikel` | `articles.index` | Artikel terbit, paginasi 9 per halaman (`?page=`) |
| GET | `/artikel/{slug}` | `articles.show` | 404 untuk draft/terjadwal/tidak ada |
| GET | `/kategori/{slug}` | `categories.show` | Artikel terbit per kategori, paginasi 9 |
| GET | `/produk` | `products.index` | Produk aktif, paginasi 9 |
| GET | `/produk/{slug}` | `products.show` | 404 untuk produk non-aktif; tombol beli nonaktif (checkout `Planned`) |
| GET | `/sitemap.xml` | `sitemap` | XML sitemap berisi URL publik saja |
| GET | `/robots.txt` | `robots` | `Disallow: /` di luar production; menyertakan URL sitemap |
