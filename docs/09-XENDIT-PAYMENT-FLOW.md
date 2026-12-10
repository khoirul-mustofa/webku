# 09 — Xendit Payment Flow

## Prinsip keamanan
Backend membuat order dan menghitung nominal dari data katalog/database. Frontend tidak boleh menentukan harga final atau mengubah status pembayaran.

## Alur konseptual
1. Customer memulai checkout.
2. Backend memvalidasi produk, harga, stok/availability, dan customer context.
3. Backend membuat order dengan reference unik dan status awal.
4. Backend membuat payment request ke Xendit menggunakan konfigurasi server.
5. Frontend menerima instruksi pembayaran yang aman.
6. Xendit mengirim webhook ke endpoint server.
7. Server memverifikasi webhook sesuai mekanisme resmi yang digunakan, mencocokkan reference, amount, currency, dan status.
8. Server memproses event secara idempotent dalam transaksi database.
9. Order ditandai paid hanya setelah status terverifikasi; license diterbitkan sesuai aturan bisnis.
10. Rekonsiliasi menangani status yang tidak sinkron.

## Wajib
- Secret hanya di server/secret manager.
- Idempotency untuk request dan webhook.
- Simpan event/reference provider yang dibutuhkan untuk audit.
- Tahan callback duplikat, retry, dan event terlambat/tidak berurutan.
- Validasi amount, currency, external reference, merchant context, dan status.
- Redirect sukses dari browser bukan bukti pembayaran.
- Jangan menerbitkan license dari client-side event.
- Siapkan refund/void/expiry handling setelah kebijakan bisnis ditetapkan.

## Konfigurasi
Nama env dan callback URL aktual dicatat di `docs/14-ENVIRONMENT-VARIABLES.md`. Jangan menulis secret atau nilai produksi di dokumentasi.
