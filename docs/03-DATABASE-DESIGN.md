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
