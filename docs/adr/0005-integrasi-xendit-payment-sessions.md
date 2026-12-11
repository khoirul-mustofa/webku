# 0005: Integrasi Xendit lewat Payment Sessions dan HTTP client Laravel

- Status: **Accepted** (pemilik produk, 2026-12-11: "untuk cara bayar dan library pilih yang terbaik"). Task RTD-043
- Tanggal / owner: 2026-12-11 / Claude Code (diputuskan atas delegasi Khoirul Mustofa)

## Context
Checkout butuh pembayaran Xendit dengan VA bank, QRIS, e-wallet, dan kartu (ADR 0004: sekali bayar, wajib akun). Dokumentasi Xendit saat ini menyebut Invoice API sebagai *Legacy Payment Link API* dan mengarahkan integrasi baru ke **Payment Sessions API**.

## Decision
1. **Payment Sessions API, mode `PAYMENT_LINK`** (`POST /sessions`, `session_type: PAY`): pembeli diarahkan ke halaman bayar hosted Xendit. Data kartu tidak pernah melewati server kita, semua metode bayar tersedia tanpa UI tambahan.
2. **Tanpa SDK.** Client kecil `App\Services\Payments\XenditClient` memakai HTTP client Laravel (Basic Auth secret key, timeout 5/15 detik). Hanya dua endpoint yang dipakai (`POST /sessions`, `GET /sessions/{id}`), sehingga SDK resmi (MIT) tidak sebanding dengan dependency yang ditambahkan, dan `Http::fake` memudahkan test.
3. **Verifikasi berlapis untuk webhook** (`POST /webhooks/xendit`):
   - header `x-callback-token` dicocokkan timing-safe dengan `XENDIT_WEBHOOK_TOKEN`;
   - isi webhook tidak dipercaya: status sesi diambil ulang dari `GET /sessions/{id}`, lalu reference, amount, currency, dan `session_type` dicocokkan dengan order;
   - perubahan status dalam transaksi DB dengan row lock, idempotent (webhook ganda, retry, replay, dan urutan terbalik aman).
4. Halaman kembali (`/akun/pesanan/{reference}`) juga memakai `GET /sessions/{id}` untuk sinkron cepat (dibatasi sekali per 10 detik). Redirect browser tidak pernah menandai lunas.
5. Order menyimpan snapshot produk dan nominal dari database. Sesi berlaku 24 jam (`XENDIT_SESSION_TTL_MINUTES`) agar transfer VA sempat dilakukan.

## Alternatives considered
- **Invoice API (`/v2/invoices`):** fitur setara dan banyak contoh, tetapi berstatus legacy.
- **Payment Request API / Components:** form bayar di situs sendiri; UI dan kepatuhan lebih berat.
- **SDK `xendit/xendit-php`:** MIT dan resmi, tetapi menambah dependency besar untuk dua endpoint.

## Consequences
- Production butuh `XENDIT_SECRET_KEY` (secret key, bukan public key), `XENDIT_WEBHOOK_TOKEN`, URL webhook terdaftar di dashboard Xendit, dan `APP_URL` HTTPS (return URL Xendit wajib HTTPS).
- Webhook butuh API Xendit hidup; bila gagal, endpoint membalas 503 agar Xendit mengirim ulang.
- Rekonsiliasi terjadwal untuk order tertunda yang webhooknya tidak pernah sampai masih `Planned`.
