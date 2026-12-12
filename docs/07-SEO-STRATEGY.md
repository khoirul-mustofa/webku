# 07: SEO Strategy

- Prioritaskan artikel/tutorial berkualitas dengan struktur heading yang jelas.
- Standar isi artikel (staf dan AI) dan checklist review ada di `docs/15-CONTENT-STANDARD.md`.
- Gunakan URL stabil, slug deskriptif, title/meta description unik, canonical, breadcrumbs, dan internal links.
- Pastikan artikel dan halaman katalog penting dapat di-crawl.
- Buat sitemap XML dan robots.txt sesuai kebutuhan.
- Terapkan structured data hanya jika konten memenuhi ketentuan.
- Hindari index untuk admin, akun, checkout, hasil pembayaran privat, dan halaman parameter duplikat.
- Buat strategi redirect untuk perubahan slug/URL (artikel dan produk sudah: RTD-037; kategori `Planned`).
- Pantau index coverage, search performance, dan Core Web Vitals.

## Implementasi saat ini (RTD-007)
- Halaman dibangun dengan Vue + Inertia dan di-SSR (`resources/js/ssr.js`, `php artisan inertia:start-ssr`) agar isi artikel/produk ada di HTML awal. SSR wajib berjalan di production; tanpa SSR konten jatuh ke client-side rendering.
- Root template `resources/views/app.blade.php` menyetel `<title>`, meta description, canonical (termasuk `?page=` untuk halaman paginasi), Open Graph, dan `lang`. Format `<title>`: `Judul | RakitIde`, halaman paginasi `Judul (Halaman N) | RakitIde`, home `RakitIde: Artikel, Tutorial & Aplikasi Digital` (`App\Support\Seo`). Artikel bersampul menambah `og:image` (URL absolut), `twitter:card=summary_large_image`, dan `image` di JSON-LD Article (RTD-035).
- JSON-LD: `WebSite` (home), `Article` (detail artikel), `SoftwareApplication` + `Offer` (detail produk). Tidak ada rating/review.
- `/sitemap.xml` dinamis (home, listing, kategori, artikel terbit, produk aktif); `/robots.txt` dinamis dan memblokir indexing di luar `APP_ENV=production`.
- Halaman 404 memakai `noindex, follow`. Breadcrumb tampil sebagai navigasi (structured data breadcrumb masih `Planned`).
- Slug artikel/produk yang berubah dicatat di `slug_redirects`; URL lama dibalas `301` langsung ke URL terkini (tanpa rantai redirect), hanya bila kontennya masih tampil publik. Selain itu 404 (RTD-037).
