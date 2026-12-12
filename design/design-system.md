# Rakitide Design System

Status: `Proposed`, perlu diselaraskan dengan prototipe FigCraft yang disetujui.

## Prinsip visual
Modern, minimal, readable, content-first, jelas pada alur pembelian, dan konsisten lintas halaman.

## Token yang perlu ditetapkan
- Color: brand, neutral, semantic success/warning/danger/info, surface, border.
- Typography: font family, scale, weight, line-height.
- Spacing: skala konsisten.
- Radius, shadow/elevation, breakpoints, container widths.
- Motion: durasi dan reduced-motion behavior.

## Komponen
Button, input, select, checkbox, badge, card, modal/dialog, navigation, pagination, article card, product card, price summary, alert/toast, table, admin form.

Jangan menetapkan nilai token final sebelum disetujui melalui desain.

## Token sementara yang dipakai kode (Proposed, RTD-007)
Didefinisikan di `resources/css/app.css` (`@theme`) agar halaman publik dapat dibangun sebelum desain final:
- Font: system UI stack (tanpa web font eksternal).
- Warna brand diturunkan dari logo (RTD-059): `brand-500` `#FF6B2C` (oranye logo, hanya dekoratif/latar navy), `brand-600` `#CC4310` (tombol, teks putih 4,8:1), `brand-700` `#B93D0C` (link/teks, 5,6:1 di putih), `brand-900` `#1B1F3B` (navy logo, hover link), `brand-50`/`brand-100` latar lembut. Oranye logo jangan dipakai untuk teks di atas putih (2,8:1). Neutral memakai palet `slate` Tailwind.
- Logo: `public/logo.svg` (sumber), komponen `Components/AppLogo.vue` (inline SVG, dekoratif di samping nama situs), favicon `public/favicon.svg` + `favicon.ico` (16/32/48) + `apple-touch-icon.png` (180), `logo-512.png` untuk `og:image` default. Ubah semuanya bersamaan.
- Komponen produk (RTD-060): `ProductIcon` (ikon unggahan atau huruf awal di kotak navy), `ProductCard` (sampul 16:10 dari screenshot pertama, cadangan navy bermotif logo), `ProductGallery` (gambar utama + thumbnail + lightbox `<dialog>`), `ArticleCard` dengan sampul cadangan bermotif logo; admin: `GalleryField`, `CoverImageField` (prop `label`, `hint`, `frameClass`).
- Radius kartu `rounded-xl` (kartu katalog `rounded-2xl`), tombol `rounded-lg`; container `max-w-6xl`, artikel `max-w-3xl`.
Ganti nilai ini saat token FigCraft disetujui.
