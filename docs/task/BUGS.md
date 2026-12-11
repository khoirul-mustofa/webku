# Bugs

Bug terverifikasi dicatat di bawah.

Format:
- ID
- Severity / priority
- Affected version/commit
- Steps to reproduce
- Expected vs actual
- Impact
- Workaround
- Linked task
- Regression test

## RTD-052: Staging error 500 setelah handler PHP diubah lewat cPanel

- Status: Fixed (2026-12-11)
- Gejala: semua halaman `rakitide.my.id` menampilkan "Terjadi kesalahan" (500); log: `could not find driver (Connection: mysql)`.
- Penyebab: cPanel MultiPHP Manager menambahkan `AddHandler application/x-httpd-ea-php84` ke `public/.htaccess`; `ea-php84` tidak punya `pdo_mysql`, berbeda dengan PHP 8.4 CloudLinux yang dipakai sebelumnya.
- Perbaikan: `public/.htaccess` dikembalikan ke versi repo; skrip deploy kini menjalankan health check; catatan di `docs/10`.


## RTD-056: Checkout kedua oleh pembeli yang sama selalu gagal

- Status: Fixed (2026-12-11)
- Severity: High (pembeli hanya bisa membeli sekali)
- Versi terdampak: sejak RTD-043 (`XenditClient::createSession`)
- Gejala: "Pembayaran sedang tidak tersedia"; order `failed`; log `Xendit request failed` status 409 `DUPLICATE_ERROR` "customer: The reference_id entered has been used before". Di staging: 4 order gagal (2026-12-11 18.56 sampai 19.42 WIB).
- Penyebab: objek `customer` di sesi memakai `reference_id` tetap `user-<id>`. Xendit membuat customer baru dari objek itu di checkout pertama dan menolak reference yang sama di checkout berikutnya.
- Perbaikan: `reference_id` customer unik per order (`customer-<reference order>`). Konsekuensi: satu pembeli bisa tercatat sebagai beberapa customer di dashboard Xendit; sumber kebenaran tetap tabel `users`/`orders`.
- Regression test: `CheckoutTest::test_second_purchase_by_same_customer_sends_a_new_customer_reference`.

## RTD-057: Label kategori artikel tampil kosong

- Status: Fixed (2026-12-12)
- Severity: Medium (tampilan publik terlihat rusak, tidak ada data hilang)
- Versi terdampak: sejak halaman publik dibuat (RTD-003, `ArticleResource`)
- Gejala: badge kategori di kartu artikel (home, `/artikel`, kategori) berupa pil kosong; breadcrumb halaman artikel berhenti di "Beranda / Artikel /" tanpa nama kategori.
- Penyebab: `ArticleResource` mengembalikan `CategoryResource` di dalam closure `whenLoaded`, sehingga ikut dibungkus `{"data": {...}}` saat diserialisasi. Frontend membaca `article.category.name` yang jadi `undefined`.
- Perbaikan: resource kategori di-`resolve()` agar dikirim sebagai objek datar.
- Regression test: `PublicPagesTest::test_article_category_is_sent_without_resource_wrapper`.
