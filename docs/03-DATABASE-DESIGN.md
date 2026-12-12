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
| `products` | `name`, `slug`, `tagline`, `icon_image`, `gallery` (JSON, RTD-060), `description` (Markdown), `price` (unsigned bigint, unit terkecil, yaitu rupiah untuk IDR), `sale_price` + `sale_ends_at` (promo, RTD-068), `renewal_price` (RTD-069), `currency` (char 3, default `IDR`), `version`, `activation_limit` (RTD-044), `meta_title`, `meta_description`, `status` (`draft`/`active`) | `slug` unique; index (`status`, `created_at`) |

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

## Perubahan RTD-043 (Implemented)

Tabel `orders` (migration `2026_12_11_043057_create_orders_table`, tanpa `down()`):

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `reference` | string 40, unique | `RI-<ULID>`, dikirim ke Xendit sebagai `reference_id`; dipakai di URL `/akun/pesanan/{reference}` |
| `type` | string 20, default `purchase` | `purchase`, `upgrade` (RTD-063), atau `renewal` (RTD-069) (`App\Enums\OrderType`) |
| `user_id` | FK `users`, `restrictOnDelete` | Pembeli |
| `product_id` | FK `products`, nullable, `nullOnDelete` | Produk boleh dihapus; snapshot tetap ada. Untuk upgrade: produk Pro tujuan |
| `target_license_id` | FK `licenses`, nullable, `nullOnDelete` | Lisensi yang di-upgrade (RTD-063) atau diperpanjang (RTD-069); null untuk pembelian |
| `license_changes` | json nullable | Nilai lisensi `before`/`after` upgrade (edisi, produk, versi, `updates_until`), dipakai refund untuk mengembalikan; null bila upgrade belum/tidak diterapkan |
| `product_name`, `product_version` | string 150 / 30 nullable | Snapshot saat checkout |
| `amount`, `currency` | unsigned bigint / char 3 | Dari `products` saat checkout, tidak pernah dari request |
| `status` | string 20 | `pending`, `paid`, `expired`, `failed`, `refunded` (`App\Enums\OrderStatus`) |
| `payment_session_id` | string 64, nullable, unique | `ps-...` dari Xendit |
| `payment_url` | string 255, nullable | Halaman bayar hosted |
| `payment_id` | string 64, nullable | `py-...` setelah lunas |
| `expires_at`, `paid_at` | timestamp nullable | |
| `refunded_at` | timestamp nullable | Waktu admin mencatat refund (RTD-045) |
| `refund_reason` | string 500 nullable | Alasan refund dari admin (RTD-045) |
| `created_at`, `updated_at` | timestamp | Index `(user_id, status)`, `(status, created_at)` |

Kolom status/pembayaran tidak mass-assignable; hanya `App\Services\Payments\OrderPaymentService` yang mengubahnya.

Tabel `payment_webhook_events` (migration `2026_12_11_043059_create_payment_webhook_events_table`, tanpa `down()`, append-only): `id`, `provider`, `event`, `payment_session_id` (index), `order_id` (FK nullable, `nullOnDelete`), `payload` (json), `result` (`processed`/`ignored`/`mismatch`/`error`), `note`, `created_at` (index). Webhook dengan token salah tidak disimpan. Retensi belum ada (`Planned`).

## Perubahan RTD-044 (Implemented)

- `products.activation_limit` (unsigned smallint, nullable, migration `2026_12_11_080614_add_activation_limit_to_products_table`): batas aktivasi per lisensi; null berarti tanpa batas (ADR 0004).
- `products.icon_image` (string, nullable) dan `products.gallery` (JSON, nullable), migration `2026_12_12_015116_add_media_to_products_table` (RTD-060): path hasil `ImageUploader` (`uploads/YYYY/MM/<uuid>.<ext>`, divalidasi `App\Rules\UploadedImagePath`). `gallery` berurutan `[{"path", "alt"}]`, maks `Product::GALLERY_LIMIT` (8); item pertama menjadi sampul kartu dan `og:image`. Dipilih JSON (bukan tabel terpisah) karena galeri selalu disimpan utuh bersama form produk dan tidak pernah di-query per gambar.

Tabel `licenses` (migration `2026_12_11_080614_create_licenses_table`, tanpa `down()`):

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `key` | string 40, unique | Format `XXXXX-XXXXX-XXXXX-XXXXX-XXXXX` (25 karakter acak dari alfabet tanpa `0/O/1/I/L`, sekitar 124 bit) |
| `user_id` | FK `users`, `restrictOnDelete` | Pemilik lisensi |
| `order_id` | FK `orders`, unique, `restrictOnDelete` | Satu order lunas menghasilkan tepat satu lisensi |
| `product_id` | FK `products`, nullable, `nullOnDelete` | |
| `product_name`, `product_version` | string 150 / 30 nullable | Snapshot dari order |
| `activation_limit` | unsigned smallint nullable | Snapshot dari produk saat terbit; perubahan produk tidak mengubah lisensi yang sudah terjual |
| `updates_until` | timestamp | `paid_at` + 12 bulan (`License::UPDATE_PERIOD_MONTHS`) |
| `status` | string 20 | `active`, `revoked` (`App\Enums\LicenseStatus`) |
| `revoked_at` | timestamp nullable | Diisi saat order di-refund (RTD-045, `LicenseIssuer::revokeFor()`) |
| `created_at`, `updated_at` | timestamp | Index `(user_id, status)` |

Tidak ada kolom mass-assignable; lisensi hanya dibuat oleh `App\Services\Licenses\LicenseIssuer`, di dalam transaksi yang sama dengan perubahan order menjadi `paid`.

## Perubahan RTD-069 (Implemented)

Migration `2026_12_12_072607_add_license_renewals` (tanpa `down()`):

- `products.renewal_price` (unsigned bigint, nullable): harga perpanjangan masa update 1 tahun; null berarti perpanjangan tidak dijual.
- `licenses.renewal_reminded_for` (timestamp nullable): nilai `updates_until` saat email pengingat perpanjangan dikirim, agar pengingat terkirim sekali per masa update.
- Order perpanjangan memakai `orders.type = renewal`, `target_license_id`, dan `license_changes` (`updates_until` sebelum/sesudah).

## Perubahan RTD-063 (Implemented, ADR 0006 bagian 2)

Migration `2026_12_12_070457_add_type_and_target_license_to_orders_table` (tanpa `down()`): kolom `orders.type`, `orders.target_license_id`, `orders.license_changes` (lihat tabel `orders`). Order upgrade tidak menerbitkan lisensi baru; lisensi yang sama diubah ke Pro (`edition`, `product_id`, `product_name`, `product_version`, dan `updates_until` bila lebih panjang).

## Perubahan RTD-068 (Implemented)

Migration `2026_12_12_070007_add_sale_price_to_products_table` (tanpa `down()`):

- `products.sale_price` (unsigned bigint, nullable): harga promo, wajib lebih kecil dari `price`. Selama promo berlaku, harga ini yang ditagih saat checkout (`Product::currentPrice()`) dan `price` tampil dicoret.
- `products.sale_ends_at` (timestamp UTC, nullable): akhir promo; setelah lewat, harga otomatis kembali ke `price` tanpa perlu mengubah data. Null berarti promo berlaku sampai dihapus admin.

## Perubahan RTD-047 (Implemented, ADR 0006)

Migration `2026_12_12_044310_add_license_editions_and_activations` (tanpa `down()`):

- `products.app_code` (string 50, nullable): kode aplikasi yang memakai server lisensi (mis. `web-school`); null untuk produk biasa. `products.license_edition` (string 10, nullable): `lite`/`pro` (`App\Enums\LicenseEdition`), wajib bila `app_code` terisi.
- `licenses.public_id` (string 26, unique, ULID huruf kecil): ID publik untuk klaim `sub` token (dan watermark unduhan nanti); kunci lisensi tidak pernah keluar lewat token. Baris lama diisi saat migration.
- `licenses.app_code`, `licenses.edition`: disalin dari produk saat lisensi terbit.

Tabel `license_activations`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `license_id` | FK `licenses`, `cascadeOnDelete` | |
| `domain` | string 255 | Domain yang dihitung untuk kuota: huruf kecil, tanpa skema, port, path, dan `www.` (`LicenseDomain::normalize()`) |
| `reported_domain` | string 255 | Domain persis seperti dikirim aplikasi terakhir kali (klaim `aud`) |
| `app_url`, `app_version`, `last_ip` | string nullable | Info dari pemanggilan terakhir |
| `activated_at`, `last_checked_at` | timestamp | |
| `released_at` | timestamp nullable | Diisi saat domain dilepas; baris disimpan sebagai riwayat dan tidak lagi memakai kuota |
| `released_by` | FK `users` nullable, `nullOnDelete` | Pembeli (dibatasi sekali per 30 hari) atau admin |
| `created_at`, `updated_at` | timestamp | Index `(license_id, released_at)`, `(license_id, domain)` |

Keunikan domain aktif per lisensi dijaga di kode (`LicenseActivationService`, row lock pada lisensi), bukan unique index, karena baris yang dilepas tetap disimpan. Domain uji coba (`localhost`, `127.0.0.1`, `::1`, `*.localhost`, `*.test`) tidak dicatat.

## Perubahan RTD-064 (Implemented, ADR 0006 bagian 6)

Migration `2026_12_12_063044_create_product_releases_and_license_downloads` (tanpa `down()`):

Tabel `product_releases`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `product_id` | FK `products`, `cascadeOnDelete` | |
| `version` | string 30 | Unique bersama `product_id` |
| `notes` | text nullable | Markdown, dirender `Markdown::toHtml()` |
| `released_at` | timestamp | Rilis bisa diunduh lisensi yang `updates_until`-nya tidak lebih awal dari tanggal ini |
| `file_path` | string 255 | ZIP asli di disk `local` (`storage/app/private/releases/<product_id>/<uuid>.zip`), tidak pernah disajikan langsung |
| `file_name`, `file_size`, `checksum` | string 150 / unsigned bigint / char 64 | Nama asli, ukuran byte, SHA-256 |
| `watermark_entries` | JSON nullable | Entri ZIP yang memuat `__RAKITIDE_LICENSE__`, dipindai saat unggah (entri sampai 2 MB) |
| `created_at`, `updated_at` | timestamp | Index `(product_id, released_at)` |

Tabel `license_downloads` (tanpa `updated_at`): `license_id` (FK, cascade), `product_release_id` (FK, cascade), `ip_address`, `user_agent` (255), `created_at`; index `(license_id, created_at)`.


## Perubahan RTD-072 (Implemented, ADR 0008)

- `articles.source` string 20, default `manual` (`manual` | `mcp`), dan `articles.source_client` string 100 nullable (nama token Sanctum yang membuat draf). Hanya dipakai admin; tidak dikirim ke halaman publik.
- Tabel `personal_access_tokens` (migration bawaan Sanctum): `tokenable` (morph, alias `user`), `name`, `token` (SHA-256, unique), `abilities` (selalu `["content:draft"]`), `last_used_at`, `expires_at` (index; maks 90 hari), timestamps.
