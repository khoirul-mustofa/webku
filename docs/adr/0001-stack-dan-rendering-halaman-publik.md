# 0001: Stack dan rendering halaman

- Status: **Accepted** (2026-12-11, keputusan pemilik produk: semua halaman/frontend memakai Vue.js rilis terbaru; task RTD-002)
- Tanggal / owner: 2026-12-10 (usulan awal), direvisi 2026-12-11 / Khoirul Mustofa

## Context
Repository berisi Laravel 12, Vite 6, dan Tailwind CSS v4. Usulan awal ADR ini (2026-12-10) memakai Blade untuk halaman publik dan Vue hanya untuk admin. Pemilik produk kemudian memutuskan **seluruh halaman dan frontend memakai Vue.js rilis terbaru**. Halaman artikel dan produk tetap harus dapat di-crawl mesin pencari (`docs/07-SEO-STRATEGY.md`) dan cepat untuk trafik pembaca tinggi (`docs/08-PERFORMANCE-SCALABILITY.md`). Database lokal yang berjalan adalah MySQL.

## Decision
1. **Monolit Laravel 12** sebagai satu-satunya backend (content, catalog, order, payment, license, admin).
2. **Semua halaman (publik, akun, checkout, admin) dibangun dengan Vue.js 3 rilis stabil terbaru** (saat ini `vue@3.5.47`), memakai Composition API (`<script setup>`) dan Single File Component (`.vue`).
3. **Inertia.js v3** (`inertiajs/inertia-laravel` ^3 + `@inertiajs/vue3` ^3; di-upgrade dari v2 pada 2026-12-11, RTD-031) menghubungkan controller Laravel dengan halaman Vue: controller memanggil `Inertia::render('Nama/Halaman', [...])`, komponen halaman ada di `resources/js/Pages/`, layout di `resources/js/Layouts/`, komponen bersama di `resources/js/Components/`. Tidak ada API JSON terpisah untuk halaman.
4. **Inertia SSR** (`resources/js/ssr.js`) wajib aktif di staging/production agar konten artikel/produk ada di HTML awal untuk crawler. Metadata SEO (title, description, canonical, Open Graph, JSON-LD) dirender di root Blade `resources/views/app.blade.php` dari prop `seo` sehingga tetap ada walau SSR mati.
5. **Blade hanya dipakai untuk** root template Inertia (`app.blade.php`) dan respons non-HTML seperti `sitemap.xml`. Halaman baru tidak boleh dibuat sebagai Blade view.
6. **Tailwind CSS v4** untuk styling di komponen Vue; token di `resources/css/app.css` (`@theme`).
7. **MySQL** sebagai database utama; SQLite in-memory hanya untuk test.
8. Queue dan cache tetap memakai driver `database` sampai ada metrik yang menuntut Redis.
9. Upgrade minor/patch Vue mengikuti rilis stabil terbaru; upgrade major (Vue, Inertia, Vite) dicatat sebagai task tersendiri dan diuji (termasuk SSR) sebelum digabung.

## Alternatives considered
- **Blade untuk publik + Vue untuk admin (usulan awal):** paling ringan untuk SEO, tetapi dua pola tampilan; ditolak pemilik produk demi satu stack frontend.
- **SPA Vue + API terpisah:** SEO dan autentikasi lebih berat; tidak sebanding untuk tim kecil.
- **Nuxt terpisah:** SSR bawaan, tetapi menambah aplikasi Node kedua dan duplikasi routing/auth.
- **Livewire:** bukan Vue; tidak sesuai keputusan.

## Consequences
- Satu pola frontend (Vue) untuk seluruh aplikasi; komponen dan token dapat dipakai ulang antara publik dan admin.
- Deploy membutuhkan Node.js di server dan proses SSR yang berjalan terus (`php artisan inertia:start-ssr`, diawasi supervisor/systemd). Jika proses SSR mati, Inertia jatuh ke client-side rendering: metadata tetap ada, tetapi isi halaman tidak ada di HTML awal, sehingga perlu health check.
- `npm run build` membangun bundle client dan SSR (`bootstrap/ssr/`).
- HTML hasil Markdown (`Str::markdown`, `html_input => escape`) dikirim sebagai prop dan ditampilkan dengan `v-html`; `v-html` hanya boleh untuk HTML yang sudah disanitasi server.
- Inertia v3 memakai `config/inertia.php` (`pages.paths` = `resources/js/Pages`), mengirim page object awal lewat `<script type="application/json">` (bukan atribut `data-page`), dan tidak lagi membutuhkan Axios.
- Feature test memakai assertion Inertia (`assertInertia`) untuk memeriksa komponen dan props.
