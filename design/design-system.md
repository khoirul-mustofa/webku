# Rakitide Design System

Status: `Proposed` — perlu diselaraskan dengan prototipe FigCraft yang disetujui.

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
- Warna brand: `brand-50`, `brand-100`, `brand-600`, `brand-700`, `brand-900` (indigo, OKLCH); neutral memakai palet `slate` Tailwind.
- Radius kartu `rounded-xl`, tombol `rounded-lg`; container `max-w-6xl`, artikel `max-w-3xl`.
Ganti nilai ini saat token FigCraft disetujui.
