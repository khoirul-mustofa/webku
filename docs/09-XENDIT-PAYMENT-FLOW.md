# 09: Xendit Payment Flow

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

## Implementasi saat ini (RTD-043, ADR 0005)
- API: **Payment Sessions** (`POST /sessions`, `session_type=PAY`, `mode=PAYMENT_LINK`), dipanggil lewat `App\Services\Payments\XenditClient` (HTTP client Laravel, Basic Auth secret key).
- Checkout `POST /produk/{slug}/beli` (login + email terverifikasi, throttle 10/menit): `OrderPaymentService::checkout()` membuat order `pending` (reference `RI-<ULID>`, nominal dan mata uang dari `products`; nominal = `Product::currentPrice()`, yaitu `sale_price` selama promo berlaku (RTD-068), selain itu `price`), lalu sesi Xendit (berlaku 24 jam), lalu pembeli diarahkan ke `payment_link_url`. Objek `customer` memakai `reference_id` unik per order (`customer-<reference>`), karena Xendit menolak reference customer yang sudah pernah dipakai (RTD-056). Order tertunda yang masih berlaku untuk produk dan harga yang sama dipakai ulang (tidak membuat sesi ganda). Gagal membuat sesi: order `failed`, pembeli melihat pesan.
- Webhook `POST /webhooks/xendit`: token `x-callback-token` (timing-safe) → event `payment_session.completed`/`.expired` → status diambil ulang lewat `GET /sessions/{id}` → dicocokkan `payment_session_id`, `reference_id`, `session_type`, `amount`, `currency` → diterapkan dalam transaksi + `lockForUpdate`. Semua webhook bertoken valid dicatat di `payment_webhook_events` (`processed`/`ignored`/`mismatch`/`error`).
- Transisi: `pending|expired|failed` → `paid` hanya dari sesi `COMPLETED` terverifikasi (event lunas yang datang setelah kedaluwarsa tetap dihitung); `pending` → `expired` dari `EXPIRED`/`CANCELED`; `paid`/`refunded` tidak pernah diubah webhook. Mismatch dicatat `Log::critical` dan order tidak berubah.
- Lisensi (RTD-044) diterbitkan `App\Services\Licenses\LicenseIssuer` di dalam transaksi yang sama saat order menjadi `paid`: tidak ada order lunas tanpa lisensi, dan unique `licenses.order_id` mencegah lisensi ganda. Masa update 1 tahun sejak `paid_at`; batas aktivasi disalin dari produk.
- Event `App\Events\OrderPaid` dikirim sekali setelah commit. Listener `SendOrderPaidNotification` mengirim `OrderPaidNotification` (email lewat queue, `afterCommit`) ke pembeli: nomor pesanan, produk, total, waktu bayar, kunci lisensi (hanya bila lisensi masih aktif saat email dibuat), masa update, batas aktivasi, dan tautan ke halaman pesanan. Webhook ganda tidak mengirim email ganda karena event hanya muncul pada transisi ke lunas. Di server, email terkirim saat cron `queue:work` berjalan (maksimal sekitar 1 menit).
- Halaman `/akun/pesanan/{reference}` (tujuan kembali dari Xendit) menyinkronkan order `pending` dari API Xendit, paling sering sekali per 10 detik.
- Rekonsiliasi (RTD-046): `php artisan orders:reconcile` dijadwalkan setiap 10 menit (`routes/console.php`). Order `pending` berumur minimal 10 menit (maks 100 per jalan, urut `expires_at`) disinkronkan lewat `OrderPaymentService::syncFromProvider()`, jadi verifikasi dan idempotensinya sama dengan webhook; order tanpa sesi Xendit yang lewat `expires_at` ditandai `expired`. Gagal di satu order dicatat di log dan tidak menghentikan order lain.
- Refund manual (RTD-045, ADR 0004): admin mengembalikan dana lewat dashboard Xendit (ID pembayaran tampil di `/admin/orders/{reference}`), lalu mencatatnya di halaman itu dengan alasan. `OrderPaymentService::refund()` dalam satu transaksi dengan row lock: order `paid` → `refunded` (`refunded_at`, `refund_reason`), lisensi dicabut (`revoked`), audit log `order.refunded`; setelah commit pembeli menerima `OrderRefundedNotification` (queue). Hanya admin (gate `refund-orders`). Batas 7 hari sejak `paid_at` (`Order::REFUND_WINDOW_DAYS`) ditampilkan sebagai peringatan, tidak memblokir, karena pengajuan pembeli bisa diproses setelah batas. Belum memakai Refund API Xendit; pengajuan refund oleh pembeli masih lewat kontak di luar aplikasi.
- Lisensi aplikasi (RTD-047, ADR 0006): `LicenseIssuer` menyalin `app_code` dan edisi (`lite`/`pro`) dari produk. Aplikasi pembeli mengaktifkan lisensi lewat `POST /api/license/activate` (detail di `docs/04`); token JWT RS256 berlaku 30 hari, jadi lisensi yang dicabut karena refund berhenti paling lambat saat token terakhirnya kedaluwarsa (ditambah masa tenggang di aplikasi). Pemegang lisensi aktif mengunduh rilis yang masuk masa update dari `/akun` (RTD-064); lisensi yang dicabut kehilangan akses unduhan seketika. Upgrade Lite ke Pro: lihat poin berikut.

Teruji (`tests/Feature/XenditWebhookTest.php`, `CheckoutTest.php`, `LicenseTest.php`): token salah/kosong, webhook ganda/replay, isi webhook palsu (API bilang masih `ACTIVE`), mismatch amount/currency/reference, event terlambat dan urutan terbalik, sesi tidak dikenal, API Xendit gagal (503 agar dikirim ulang), harga dari request diabaikan, lisensi terbit tepat sekali dan tidak terbit untuk order yang belum lunas.
- Upgrade Lite ke Pro (RTD-063, ADR 0006 bagian 2): kartu lisensi Lite aktif di `/akun` menawarkan upgrade bila ada produk Pro aktif dengan `app_code` sama. `LicenseUpgrader::quote()` menghitung nominal = `currentPrice()` Pro dikurangi `currentPrice()` produk Lite asal lisensi (nominal 0 tidak ditawarkan karena tidak bisa dibayar lewat Xendit). `OrderPaymentService::checkoutUpgrade()` membuat order `type=upgrade` dengan `target_license_id`, memakai ulang order tertunda yang sama. Saat lunas, dalam transaksi yang sama, `LicenseUpgrader::apply()` mengubah lisensi itu menjadi Pro (kunci dan domain tetap; masa update 1 tahun sejak bayar atau tetap bila lebih panjang) dan menyimpan `license_changes`. Lisensi yang sudah Pro atau dicabut saat pembayaran masuk tidak diubah; admin melihat peringatan di detail pesanan. Refund order upgrade mengembalikan lisensi ke Lite (tidak dicabut; masa update dikembalikan bila belum berubah lagi), audit `license: Pro → Lite`, dan email refund menyebut lisensi kembali ke Lite. Pembeli mengaktifkan ulang kunci yang sama di aplikasi agar token baru berisi `edition=pro`.
- Perpanjangan masa update (RTD-069): produk dengan `renewal_price` menawarkan perpanjangan di kartu lisensi aktif mulai 60 hari sebelum `updates_until` (`LicenseRenewer::OFFER_DAYS_BEFORE`), juga setelah lewat. `OrderPaymentService::checkoutRenewal()` membuat order `type=renewal` (alur pembayaran sama dengan upgrade). Saat lunas, `LicenseRenewer::apply()` menambah 1 tahun dari `updates_until` lama, atau dari tanggal bayar bila sudah lewat, dan menyimpan `license_changes`. Lisensi yang dicabut tidak diperpanjang (peringatan di detail pesanan admin). Refund mengembalikan `updates_until` bila belum berubah lagi; lisensi tidak dicabut. `php artisan licenses:remind-renewal` (terjadwal 09.00 WIB) mengirim email pengingat sekali per masa update ke lisensi yang berakhir dalam 14 hari dan produknya menjual perpanjangan.

## Konfigurasi
Nama env dicatat di `docs/14-ENVIRONMENT-VARIABLES.md`. URL webhook yang didaftarkan di dashboard Xendit (Settings → Webhooks, event Payment Session): `https://<domain>/webhooks/xendit`. Jangan menulis secret atau nilai produksi di dokumentasi.
