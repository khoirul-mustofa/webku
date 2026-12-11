# 03 — Database Design

## Domain/entity konseptual
- users, roles, permissions, role_user/user_roles (sesuaikan strategi auth).
- articles, categories, tags, article_tag, media.
- products/applications, product_versions, pricing.
- orders, order_items, payment_attempts/payments.
- licenses, license_activations/devices.
- audit_logs, notifications.

Nama tabel dan relasi final harus mengikuti stack dan migration aktual.

## Aturan desain
- Gunakan primary key dan foreign key yang konsisten.
- Tambahkan unique constraint untuk slug/reference/license key sesuai kebutuhan.
- Index kolom pencarian, join, filter, dan sort yang sering digunakan; validasi dengan query plan.
- Simpan nominal sebagai integer unit terkecil atau tipe decimal yang aman; jangan gunakan floating point untuk uang.
- Simpan timestamps dan timezone secara konsisten.
- Hindari menyimpan data kartu pembayaran sensitif.
- Gunakan transaksi untuk order/payment/license issuance yang harus atomik.

## Perubahan schema
Setiap migration harus direview, diuji pada database development/staging, dan memiliki rencana rollback atau mitigasi. Update dokumen ini setelah struktur benar-benar berubah.

## Tabel yang sudah diimplementasikan (Implemented, RTD-007)

| Tabel | Kolom penting | Constraint / index |
|---|---|---|
| `categories` | `name`, `slug`, `description` | `slug` unique |
| `articles` | `category_id` (nullable, FK `categories`, null on delete), `author_id` (nullable, FK `users`, null on delete), `title`, `slug`, `excerpt`, `body` (Markdown), `meta_title`, `meta_description`, `status` (`draft`/`published`), `published_at` | `slug` unique; index (`status`, `published_at`) |
| `products` | `name`, `slug`, `tagline`, `description` (Markdown), `price` (unsigned bigint, unit terkecil — IDR rupiah), `currency` (char 3, default `IDR`), `version`, `meta_title`, `meta_description`, `status` (`draft`/`active`) | `slug` unique; index (`status`, `created_at`) |

Artikel tampil publik hanya jika `status = published` dan `published_at <= now()`. Produk tampil hanya jika `status = active`. Tag, media, dan pricing/versi terpisah masih `Planned`.
