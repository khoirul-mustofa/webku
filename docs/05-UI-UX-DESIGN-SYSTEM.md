# 05 — UI/UX Design System

## Prinsip
Modern, bersih, konsisten, responsive, accessible, dan berorientasi pada keterbacaan konten serta kejelasan transaksi.

## Halaman utama yang direncanakan
Home, article listing/detail, category/tag, product listing/detail, checkout, payment result, account, order history, license management, admin dashboard, content editor.

## Halaman yang sudah diimplementasikan (RTD-007)
Home, article listing, article detail, category, product listing, product detail, 404 — Vue 3 + Tailwind di `resources/js/Pages/` (`Home.vue`, `Articles/Index.vue`, `Articles/Show.vue`, `Products/Index.vue`, `Products/Show.vue`, `Error.vue`) dengan layout `resources/js/Layouts/PublicLayout.vue`. Komponen bersama di `resources/js/Components/`: `ArticleCard`, `ProductCard`, `EmptyState`, `Pagination`, `Breadcrumb`. Tampilan memakai token sementara (`Proposed`) sampai desain FigCraft disetujui (RTD-004). Halaman lain tetap `Planned`.

## Teknologi frontend
Semua halaman (publik, akun, checkout, admin) dibangun dengan Vue.js 3 rilis terbaru lewat Inertia.js v2 (ADR 0001). Gunakan `<script setup>`, satu root element per komponen, `<Link>` Inertia untuk navigasi internal, dan komponen bersama sebelum membuat yang baru. Halaman Blade baru tidak dibuat.

## States wajib
Loading, empty, error, success, disabled, validation, unauthorized, not-found.

## Design handoff
Ikuti `design/design-system.md`, `.ai/DESIGN-RULES.md`, dan `.ai/FIGCRAFT-WORKFLOW.md`. Simpan artefak dan catatan di `design/`. Tandai layar yang belum diimplementasikan sebagai `Planned`.
