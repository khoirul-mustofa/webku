# 05: UI/UX Design System

## Prinsip
Modern, bersih, konsisten, responsive, accessible, dan berorientasi pada keterbacaan konten serta kejelasan transaksi.

## Halaman utama yang direncanakan
Home, article listing/detail, category/tag, product listing/detail, checkout, payment result, account, order history, license management, admin dashboard, content editor.

## Halaman yang sudah diimplementasikan (RTD-007)
Home, article listing, article detail, category, product listing, product detail, 404: Vue 3 + Tailwind di `resources/js/Pages/` (`Home.vue`, `Articles/Index.vue`, `Articles/Show.vue`, `Products/Index.vue`, `Products/Show.vue`, `Error.vue`) dengan layout `resources/js/Layouts/PublicLayout.vue`. Komponen bersama di `resources/js/Components/`: `ArticleCard`, `ProductCard`, `EmptyState`, `Pagination`, `Breadcrumb`. Tampilan memakai token sementara (`Proposed`) sampai desain FigCraft disetujui (RTD-004). Halaman lain tetap `Planned`.

## Halaman admin & auth (Implemented, RTD-032)
- Auth (`resources/js/Pages/Auth/`, layout `AuthLayout.vue`): Login, ForgotPassword, ResetPassword, ConfirmPassword, TwoFactorChallenge (kode TOTP atau kode pemulihan, `autocomplete="one-time-code"`).
- Admin (`resources/js/Pages/Admin/`, layout `AdminLayout.vue`, sidebar di desktop dan nav horizontal di mobile): Dashboard, Articles (Index/Form), Categories (Index/Form), Products (Index/Form, admin saja), Account/Password, Account/Security (aktivasi 2FA: QR + kunci setup, konfirmasi kode, kode pemulihan, buat ulang/nonaktifkan).
- Tampilan admin (RTD-038, mengikuti pola dashboard SaaS modern: sidebar tetap + command palette, KPI dengan pembanding, daftar kerja, empty state yang mengarahkan):
  - Layout `AdminLayout.vue`: sidebar gelap `slate-950` lebar 16rem di desktop (grup Utama / Konten / Katalog, ikon, penanda aktif, menu akun di bawah), bar atas + drawer di mobile (Esc dan klik latar menutup, fokus dikembalikan ke tombol menu). Slot `heading` dan `actions`, prop `description`.
  - `Admin/CommandPalette.vue`: `Ctrl K` / `⌘K` atau tombol Cari; lompat ke halaman, aksi cepat (tulis artikel, kategori/produk baru), akun, dan "Cari artikel" (ke `/admin/articles?q=`). Pola combobox + listbox, navigasi panah/Enter/Esc.
  - Navigasi didefinisikan sekali di `Components/Admin/navigation.js` (dipakai sidebar dan palette).
  - `Icon.vue`: ikon outline Heroicons v2 (MIT) inline, tanpa dependency.
  - Dashboard: sapaan sesuai jam `APP_DISPLAY_TIMEZONE`, kartu KPI (2 kolom di mobile), "Terakhir diubah", "Jadwal terbit", "Kategori teratas" (bar proporsional), banner saran 2FA bila belum aktif.
  - Sidebar desktop bisa diciutkan menjadi rail ikon 4.5rem (RTD-040): tombol di header sidebar / bawah rail, pintasan `Ctrl+\`. Di mode rail label tetap ada sebagai `sr-only` dan tampil sebagai tooltip (`.rail-tip`) saat hover/fokus; grup dipisah garis; menu akun muncul di samping. Preferensi disimpan di cookie `admin_sidebar` (path `/admin`, tidak dienkripsi) dan dibagikan sebagai prop `adminSidebarCollapsed`, sehingga SSR merender keadaan yang sama. Area konten melebar hingga `max-w-7xl`. Drawer mobile selalu lebar penuh.
  - Belum ada: dark mode, pencarian lintas entitas di palette (`Planned`).
- Audit log (RTD-034, `Admin/AuditLogs/Index.vue`, grup sidebar "Administrasi", admin saja): feed aktivitas berbentuk kalimat ("Admin Demo mengubah artikel X") dengan titik warna per jenis (hijau buat, biru ubah, merah hapus, kuning keamanan akun), waktu + IP, rincian kolom berubah di `<details>` (`<del>` nilai lama, `<ins>` nilai baru), filter jenis dan staf, empty state.
- Komponen baru: `FormField` (label + hint + error dengan `aria-describedby`/`aria-invalid`), `Alert` (`tone`: `success` / `warning` / `error`), `Admin/StatusBadge`, `Admin/AdminPagination`.
- Kelas CSS bersama di `resources/css/app.css`: `form-input`, `btn-primary`, `btn-secondary`, `btn-danger` (dasar `@utility btn`).
- State: error validasi per field + ringkasan, processing (tombol disabled), sukses (flash message), empty state pada daftar, konfirmasi sebelum hapus.
- Editor visual (RTD-039, ADR 0003): `Components/Admin/MarkdownEditor.vue` (Tiptap v3, MIT) dipakai untuk isi artikel dan deskripsi produk. v-model berisi Markdown. Toolbar ber-ikon dengan `aria-pressed`, panel tautan/gambar inline (Enter pasang, Esc batal), baris aksi tabel dan pilihan bahasa kode muncul sesuai posisi kursor, penghitung kata, tombol "Mode Markdown" (textarea mentah). Ctrl+K di dalam editor membuka tautan, bukan command palette. Toolbar sticky dan turun baris di layar sempit. Isi editor memakai kelas `.content-body` yang sama dengan halaman publik (ditambah gaya tabel, gambar, `hr`, `h4`, daftar centang).
- Upload gambar (RTD-035): panel gambar di editor punya tombol "Unggah dari komputer"; gambar juga bisa di-paste atau diseret ke editor (setelah terunggah, panel meminta deskripsi alt yang wajib). Form artikel punya `Admin/CoverImageField.vue` (area seret/pilih, pratinjau 16:9, Ganti/Hapus). Helper `Admin/uploadImage.js` memvalidasi tipe dan ukuran di browser dan menerjemahkan error server.
- Sampul tampil di `ArticleCard` (atas kartu) dan halaman artikel (di bawah header, `fetchpriority="high"`), serta sebagai `og:image` + `twitter:card=summary_large_image`.
- Belum ada: pewarnaan sintaks di halaman publik, pustaka media (pilih ulang gambar lama) (`Planned`).

## Akun pelanggan (Implemented, RTD-042)
- `Auth/Register`, `Auth/VerifyEmail` memakai `AuthLayout`. Halaman login berjudul "Masuk" (staf dan pelanggan) dengan tautan ke daftar.
- `Layouts/AccountLayout.vue` membungkus `PublicLayout`: judul, menu akun (Ringkasan, Profil & password, Keluar) di kiri pada desktop dan baris horizontal di mobile.
- `Account/Dashboard`: empty state lisensi dan pesanan. `Account/Profile`: form profil dan ganti password, peringatan kuning bila email belum terverifikasi.
- Header publik: tamu melihat tombol "Masuk", pelanggan "Akun", staf "Admin".

## Teknologi frontend
Semua halaman (publik, akun, checkout, admin) dibangun dengan Vue.js 3 rilis terbaru lewat Inertia.js v2 (ADR 0001). Gunakan `<script setup>`, satu root element per komponen, `<Link>` Inertia untuk navigasi internal, dan komponen bersama sebelum membuat yang baru. Halaman Blade baru tidak dibuat.

## States wajib
Loading, empty, error, success, disabled, validation, unauthorized, not-found.

## Design handoff
Ikuti `design/design-system.md`, `.ai/DESIGN-RULES.md`, dan `.ai/FIGCRAFT-WORKFLOW.md`. Simpan artefak dan catatan di `design/`. Tandai layar yang belum diimplementasikan sebagai `Planned`.
