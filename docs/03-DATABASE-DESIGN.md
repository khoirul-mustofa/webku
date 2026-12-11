# 03: Database Design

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
| `products` | `name`, `slug`, `tagline`, `description` (Markdown), `price` (unsigned bigint, unit terkecil, yaitu rupiah untuk IDR), `currency` (char 3, default `IDR`), `version`, `meta_title`, `meta_description`, `status` (`draft`/`active`) | `slug` unique; index (`status`, `created_at`) |

Artikel tampil publik hanya jika `status = published` dan `published_at <= now()`. Produk tampil hanya jika `status = active`. Tag, media, dan pricing/versi terpisah masih `Planned`.

## Perubahan RTD-032 (Implemented)

| Tabel | Kolom | Keterangan |
|---|---|---|
| `users` | `role` (string 20, nullable, index) | `admin` / `editor` (`App\Enums\UserRole`); `null` = bukan staf. Tidak mass-assignable. Migration `2026_12_11_004433_add_role_to_users_table`. |

## Perubahan RTD-033 (Implemented)

| Tabel | Kolom | Keterangan |
|---|---|---|
| `users` | `two_factor_secret` (text, nullable) | Secret TOTP, terenkripsi dengan `APP_KEY` (encrypter Fortify). Di-hidden dari serialisasi. |
| `users` | `two_factor_recovery_codes` (text, nullable) | JSON 8 kode pemulihan, terenkripsi. Kode yang dipakai langsung diganti. Di-hidden. |
| `users` | `two_factor_confirmed_at` (timestamp, nullable) | 2FA dianggap aktif hanya bila secret ada **dan** kolom ini terisi. |

Migration `2026_12_11_010648_add_two_factor_columns_to_users_table` (salinan migration Fortify). Rotasi `APP_KEY` membuat secret lama tidak bisa didekripsi, sehingga staf harus mengatur ulang 2FA.

Tabel `password_reset_tokens` dan `sessions` bawaan Laravel kini dipakai oleh Fortify (reset password, session login).

## Perubahan RTD-034 (Implemented)

Tabel baru `audit_logs` (migration `2026_12_11_025054_create_audit_logs_table`). Append-only: aplikasi tidak punya fitur ubah/hapus, dan migration sengaja tanpa `down()` agar rollback tidak menghapus jejak.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `user_id` | FK `users`, nullable, `nullOnDelete` | Pelaku; `null` untuk aksi dari konsol (CLI) |
| `actor_name` | string, nullable | Snapshot nama pelaku (`Konsol (CLI)` untuk command) |
| `action` | string 60 | Mis. `article.updated`, `user.role_changed`, `user.two_factor_disabled` |
| `subject_type`, `subject_id` | string 40 / bigint, nullable, index gabungan | Alias morph map (`article`, `category`, `product`, `user`), bukan nama class |
| `subject_label` | string, nullable | Snapshot judul/nama subjek, tetap terbaca setelah subjek dihapus |
| `changes` | json, nullable | `{"kolom": {"from": lama, "to": baru}}`; teks dipotong 120 karakter; atribut hidden (password, secret 2FA) dan timestamp tidak pernah dicatat |
| `ip_address` | string 45, nullable | IP request |
| `created_at` | timestamp, index | Tanpa `updated_at` |

Morph map dipaksa (`Relation::enforceMorphMap` di `AppServiceProvider`). Retensi/pruning belum ada (`Planned`).

## Perubahan RTD-035 (Implemented)

| Tabel | Kolom | Keterangan |
|---|---|---|
| `articles` | `cover_image` (string, nullable) | Path gambar sampul di disk `public` (`uploads/YYYY/MM/<uuid>.jpg\|png\|webp`). Divalidasi terhadap pola path dan keberadaan file. Migration `2026_12_11_033241_add_cover_image_to_articles_table` (tanpa `down()`, lihat catatan audit log). |

File upload belum punya tabel sendiri; jejaknya ada di `audit_logs` (`image.uploaded`). Pembersihan file yatim (diunggah tetapi tidak dipakai) belum ada (`Planned`).

## Perubahan RTD-037 (Implemented)

Tabel baru `slug_redirects` (migration `2026_12_11_034804_create_slug_redirects_table`, tanpa `down()`): slug lama artikel/produk yang dialihkan 301 ke slug terkini.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `redirectable_type`, `redirectable_id` | string 40 / bigint, index gabungan | Alias morph map (`article`, `product`) |
| `old_slug` | string 200 | Unik per `redirectable_type` |
| `created_at` | timestamp | Tanpa `updated_at` |

Diisi otomatis oleh trait `App\Models\Concerns\HasSlugRedirects` (event `updated` saat slug berubah). Slug yang kembali dipakai sebagai slug aktif dihapus dari tabel ini, dan baris ikut terhapus saat model dihapus. Kategori belum memakai redirect (`Planned`).
