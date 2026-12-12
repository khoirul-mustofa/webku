# 0006: Server lisensi, edisi Lite/Pro, unduhan, dan web demo

- Status: **Accepted** (pemilik produk, 2026-12-12: "setuju ADR 0006"). Task RTD-047 (server lisensi) dan turunannya (lihat Rencana implementasi)
- Tanggal / owner: 2026-12-12 / Claude Code (keputusan bisnis dari Khoirul Mustofa, 2026-12-12)

## Context
Aplikasi pertama yang dijual adalah Web School (Laravel + Inertia), dipasang sendiri oleh pembeli di hosting mereka. Pemilik produk memutuskan (2026-12-12):

- tetap menjual lisensi untuk dipasang sendiri; SaaS ditunda karena tanggung jawab keamanan data sekolah;
- **dua edisi berbayar, Lite dan Pro**, masing-masing dengan lisensi sendiri;
- **1 domain per lisensi**; `localhost` dan domain `.test` gratis untuk uji coba;
- **upgrade Lite ke Pro dengan membayar selisih harga**;
- **web demo** menampilkan Pro, fitur khusus Pro diberi label, memakai akun demo;
- server lisensi adalah `rakitide.my.id`; `cmssekolah.id` dan `muslabs.id` hanya untuk uji coba saat pengembangan dan tidak dipakai pembeli.

Klien lisensi Web School saat ini: aplikasi mengirim `POST` berisi `license_key`, `domain`, `app_url`, lalu menerima JSON `{token, message}`. `token` adalah JWT RS256 yang diverifikasi dengan public key yang ikut di paket (`storage/app/keys/public_key.pem`), dengan syarat `aud` sama persis dengan domain. Status disimpan di cache 7 hari, dicek ulang saat admin login, dengan masa tenggang 14 hari bila server gagal. Kunci khusus `LITE` membuka edisi Lite tanpa menghubungi server. Celah ini harus ditutup karena Lite sekarang berbayar.

Kode PHP yang dipasang pembeli selalu bisa dibaca dan diubah. Tujuan desain ini adalah membuat pembajakan mahal, mudah dilacak, dan punya dasar hukum, bukan mustahil.

## Decision

### 1. Produk dan edisi
- Kolom baru di `products`: `app_code` (misalnya `web-school`, nullable untuk produk tanpa lisensi aplikasi) dan `license_edition` (`lite` / `pro`, nullable). Web School Lite dan Web School Pro adalah dua produk dengan `app_code` yang sama.
- Lisensi menyimpan `edition` sendiri (disalin dari produk saat terbit), sehingga upgrade cukup mengubah edisi tanpa mengganti kunci.

### 2. Upgrade Lite ke Pro
- Pemegang lisensi Lite yang aktif membeli upgrade dari halaman `/akun`. Harga = harga Pro saat itu dikurangi harga Lite saat itu (minimal 0), dihitung server.
- Order baru bertipe `upgrade` dan merujuk ke lisensi yang di-upgrade. Saat lunas, dalam transaksi yang sama: `edition` menjadi `pro`, `product_id` menjadi produk Pro, masa update menjadi 1 tahun sejak upgrade (atau tetap bila sisa masa lama lebih panjang). Kunci dan domain tidak berubah.
- Refund order upgrade mengembalikan edisi ke `lite` (lisensi tidak dicabut). Refund pembelian awal tetap mencabut lisensi (ADR 0004).

### 3. Endpoint aktivasi `POST /api/license/activate`
- Kompatibel dengan klien sekarang: input `license_key`, `domain`, `app_url`; input opsional baru `app_code` dan `app_version` dari rilis berikutnya.
- Domain dinormalisasi untuk dihitung: huruf kecil, tanpa skema, port, path, dan awalan `www.`. Klaim `aud` di token tetap persis domain yang dikirim agar cocok dengan pemeriksaan klien.
- Aturan:
  - kunci tidak ada, dicabut, atau `app_code` tidak cocok → ditolak;
  - domain yang sudah terdaftar di lisensi itu → token baru, tidak memakai kuota (cek ulang mingguan);
  - domain baru dan kuota masih ada → dicatat sebagai aktivasi;
  - kuota habis → ditolak dengan pesan yang menyebut domain yang terdaftar dan cara me-reset;
  - `localhost`, `127.0.0.1`, `::1`, `*.localhost`, `*.test` → token diberikan tanpa memakai kuota.
- Respons sukses `200 {token, message}`; gagal `4xx {message}` dalam Bahasa Indonesia. Pesan tidak membedakan "kunci tidak ada" dan "kunci dicabut" untuk mencegah tebak-tebakan kunci.
- Rate limit per IP dan per kunci. Setiap aktivasi baru dan penolakan karena kuota dicatat.

### 4. Token
- JWT RS256, header `kid` (untuk rotasi kunci). Klaim: `iss` (`https://rakitide.my.id`), `aud` (domain), `sub` (ID publik lisensi, bukan kuncinya), `app` (`app_code`), `edition` (`lite`/`pro`), `updates_until`, `iat`, `nbf`, **`exp` 30 hari**, `jti`.
- Ditandatangani dengan `openssl_sign` bawaan PHP (JWT RS256 hanya base64url + tanda tangan SHA-256), **tanpa dependency baru**. `firebase/php-jwt` berlisensi BSD-3-Clause, bukan MIT, sehingga tidak dipakai di RakitIde (tetap dipakai di sisi klien Web School).
- Pasangan kunci RSA 3072-bit dibuat di server production. Private key di luar git dan di luar folder publik, path lewat env (`LICENSE_SIGNING_KEY_PATH`, `LICENSE_SIGNING_KEY_ID`). Public key dibundel di rilis Web School dan bisa diunduh dari `GET /api/license/public-key`.
- **Private key wajib dicadangkan offline oleh pemilik.** Bila hilang, semua instalasi tidak bisa menerima token baru sampai rilis dengan public key baru dipasang.

### 5. Halaman aktivasi
- `/akun`: pembeli melihat domain aktif per lisensi, waktu cek terakhir, dan versi aplikasi. Pembeli bisa melepas domain sendiri maksimal **sekali per 30 hari** (mencegah satu lisensi dipakai bergiliran di banyak domain).
- Admin (`/admin/licenses`): melihat dan me-reset aktivasi tanpa batas waktu; setiap reset dicatat di audit log.

### 6. Rilis dan unduhan
- Tabel `product_releases`: produk, versi (SemVer), catatan rilis (Markdown), tanggal rilis, path ZIP di disk privat (bukan `public`), ukuran, checksum SHA-256. Admin mengunggah ZIP lewat panel admin.
- Unduhan hanya untuk pemilik lisensi aktif, untuk rilis yang tanggal rilisnya tidak melewati `updates_until`. Rilis Lite dan Pro terpisah; pemegang Pro juga mendapat rilis Pro.
- **Watermark per pembeli:** paket rilis berisi penanda `__RAKITIDE_LICENSE__` di beberapa file. Saat diunduh, penanda diganti sidik jari lisensi (bukan kuncinya), sehingga salinan yang bocor bisa dilacak ke lisensinya. ZIP hasil watermark dibuat saat diminta dan di-cache per lisensi + rilis.
- Setiap unduhan dicatat (lisensi, rilis, IP, waktu).

### 7. Perubahan di Web School (rilis berikutnya)
- Kunci khusus `LITE` dihapus: kedua edisi wajib aktivasi. Fitur Pro terbuka hanya bila token sah dan `edition = pro`.
- URL server lisensi dan pembelian mengarah ke `rakitide.my.id`; public key diganti milik RakitIde.
- Tanpa lisensi sah setelah masa tenggang 14 hari: panel admin terkunci ke halaman aktivasi lisensi; website publik sekolah tetap tampil dengan pemberitahuan kecil untuk admin. Pengunjung sekolah tidak ikut dihukum.
- Satu nomor versi resmi (SemVer) untuk CHANGELOG, `config`, dan nama paket. Rilis pertama lewat RakitIde: **3.0.0**, karena perubahan lisensi tidak kompatibel dengan instalasi lama.

### 8. Web demo
- `demo.rakitide.my.id` menjalankan Web School Pro dengan `DEMO_MODE=true`, memakai lisensi Pro internal milik admin.
- Akun demo ditampilkan di halaman produk. Data dan upload direset otomatis setiap jam.
- Di mode demo dimatikan: ganti password dan email akun, pengiriman email, unggah file besar, update sistem, pengaturan lisensi. Menu khusus Pro diberi label "Pro".
- Demo di-`noindex` agar tidak bersaing dengan halaman produk di mesin pencari.

### 9. Perlindungan hukum
Syarat & Ketentuan diperbarui dengan ketentuan lisensi (EULA): lisensi untuk satu domain, dilarang menyalin, membagikan, menjual ulang, atau menghapus pemeriksaan lisensi; pelanggaran berakibat pencabutan lisensi tanpa refund. Tanggal `updated` di `LEGAL_PAGES` diperbarui.

## Alternatives considered
- **SaaS multi-tenant:** kode tidak pernah keluar, tetapi tanggung jawab keamanan data semua sekolah ada pada pemilik. Ditunda (keputusan pemilik, 2026-12-12).
- **Lite gratis tanpa lisensi:** pintu masuk penjualan Pro, tetapi ZIP bisa dibagikan bebas. Ditolak pemilik produk.
- **Token tanpa `exp`:** lisensi yang dicabut tetap hidup selamanya lewat server palsu. Ditolak.
- **`firebase/php-jwt` di RakitIde:** praktis, tetapi lisensi BSD-3-Clause melanggar aturan dependency MIT; tanda tangan manual cukup kecil dan mudah diuji.
- **Enkripsi kode (ionCube):** menambah lapisan perlindungan, tetapi berbayar dan butuh loader di hosting pembeli. Tidak termasuk keputusan ini; bisa ditambahkan tanpa mengubah kontrak API.

## Consequences
- Migration baru: kolom `app_code`, `license_edition` di `products`; `edition` di `licenses`; tipe order dan relasi ke lisensi untuk upgrade; tabel `license_activations`, `product_releases`, `license_downloads`.
- Env baru: `LICENSE_SIGNING_KEY_PATH`, `LICENSE_SIGNING_KEY_ID`. `app:preflight` memeriksa private key tersedia.
- Backup server harus mencakup ZIP rilis di disk privat; private key dicadangkan terpisah oleh pemilik.
- Pemeriksaan lisensi di PHP tetap bisa dihapus oleh orang yang mengubah kode; watermark dan EULA menjadi alat penindakan.
- Instalasi Web School lama (milik pemilik untuk uji coba) tidak bisa diaktifkan di RakitIde sampai memakai rilis 3.0.0.

## Rencana implementasi
1. **RTD-047:** edisi di produk/lisensi, kunci RSA, endpoint aktivasi, token, halaman aktivasi `/akun` dan admin, docs 03/04/09/14.
2. **RTD-063:** checkout upgrade Lite ke Pro dan refund upgrade.
3. **RTD-064:** rilis produk, unduhan ber-watermark, log unduhan.
4. **RTD-065:** Web School 3.0.0 (repo `web-school`, lokal `../web-school`): klien lisensi baru, hapus `LITE`, edisi dari token, mode demo.
5. **RTD-066:** web demo `demo.rakitide.my.id` + EULA di Syarat & Ketentuan.
