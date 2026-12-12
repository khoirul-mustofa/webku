# 04: API Documentation

Dokumen endpoint harus mencerminkan route/controller/schema yang benar-benar ada. Jangan mengisi endpoint hipotetis sebagai API aktif.

Untuk setiap endpoint dokumentasikan:
- Method dan path.
- Status: Implemented/Planned/Deprecated.
- Authentication dan permission.
- Request schema dan validation.
- Response schema dan contoh aman.
- Error codes.
- Rate limit, pagination, idempotency, dan side effects.

## Kelompok API yang direncanakan
Content, account, catalog, orders, payments, licenses, admin. Daftar endpoint aktual ditambahkan setelah route tersedia.

## Web routes publik (Implemented, RTD-007)
Halaman Vue via Inertia v3 (`Inertia::render`, di-SSR saat server SSR berjalan), tanpa autentikasi. Request biasa mengembalikan HTML; request dengan header `X-Inertia` mengembalikan JSON page object (komponen + props) untuk navigasi SPA. Ini bukan API publik. `sitemap.xml` dan `robots.txt` bukan halaman Inertia. Belum ada endpoint JSON API.

| Method | Path | Name | Keterangan |
|---|---|---|---|
| GET | `/` | `home` | 3 artikel terbit terbaru + 3 produk aktif |
| GET | `/artikel` | `articles.index` | Artikel terbit, paginasi 9 per halaman (`?page=`) |
| GET | `/artikel/{slug}` | `articles.show` | 404 untuk draft/terjadwal/tidak ada; slug lama dibalas 301 ke slug terkini (RTD-037) |
| GET | `/kategori/{slug}` | `categories.show` | Artikel terbit per kategori, paginasi 9 |
| GET | `/produk` | `products.index` | Produk aktif, paginasi 9 |
| GET | `/produk/{slug}` | `products.show` | 404 untuk produk non-aktif; slug lama dibalas 301 ke slug terkini (RTD-037); tombol beli nonaktif (checkout `Planned`) |
| GET | `/syarat-ketentuan` | `pages.terms` | Dokumen hukum dari `resources/markdown/syarat-ketentuan.md` (RTD-058) |
| GET | `/kebijakan-privasi` | `pages.privacy` | Dokumen hukum dari `resources/markdown/kebijakan-privasi.md` |
| GET | `/kebijakan-refund` | `pages.refund` | Dokumen hukum dari `resources/markdown/kebijakan-refund.md` |
| GET | `/kontak` | `pages.contact` | Kontak dari `config/site.php` (`SITE_*`); hanya kanal yang terisi yang tampil |
| GET | `/sitemap.xml` | `sitemap` | XML sitemap berisi URL publik saja |
| GET | `/robots.txt` | `robots` | `Disallow: /` di luar production; menyertakan URL sitemap |

## Checkout dan webhook (Implemented, RTD-043)

| Method | Path | Name | Akses | Keterangan |
|---|---|---|---|---|
| GET | `/produk/{slug}/beli` | `checkout.start` | login + verified | Hanya redirect ke halaman produk; dipakai tautan "Masuk untuk membeli" agar setelah login pembeli kembali ke produk |
| POST | `/produk/{slug}/beli` | `checkout.store` | login + verified, throttle 10/menit | Tanpa body. Produk harus aktif (404) dan berharga > 0. Sukses: 409 `X-Inertia-Location` ke halaman bayar Xendit. Gagal: kembali dengan flash `error` |
| POST | `/webhooks/xendit` | `webhooks.xendit` | header `x-callback-token`, tanpa CSRF, throttle 120/menit | 401 token salah; 200 diproses/diabaikan; 503 bila verifikasi ke API Xendit gagal (Xendit mengirim ulang). Lihat `docs/09` |
| GET | `/akun/pesanan/{reference}` | `account.orders.show` | pemilik order (lain: 404), verified | Detail pesanan; order `pending` disinkronkan dari API Xendit (maks sekali/10 detik) |
| GET | `/admin/orders` | `admin.orders.index` | admin (gate `view-orders`) | Daftar order, filter `q` (reference/email) dan `status`; 20 per halaman; reference menaut ke detail |
| GET | `/admin/orders/{order:reference}` | `admin.orders.show` | admin (gate `view-orders`) | Detail order: pelanggan, ID pembayaran/sesi Xendit, lisensi (kunci tersamar), batas refund 7 hari, form refund bila lunas |
| POST | `/admin/orders/{order:reference}/refund` | `admin.orders.refund` | admin (gate `refund-orders`), throttle 10/menit | Body `reason` (wajib, 5 sampai 500 karakter). Hanya order `paid`; selain itu error validasi `reason`. Redirect ke detail dengan flash `success` |

`/akun` kini menyertakan prop `orders` (20 order terbaru pembeli).

## Lisensi (Implemented, RTD-044)

| Method | Path | Name | Akses | Keterangan |
|---|---|---|---|---|
| GET | `/admin/licenses` | `admin.licenses.index` | admin (gate `view-licenses`) | Daftar lisensi, filter `q` (email, reference order, atau kunci lengkap yang persis) dan `status`; 20 per halaman; kunci ditampilkan tersamar (5 karakter terakhir); baca saja |

Tidak ada endpoint baru untuk pelanggan: `/akun` menyertakan prop `licenses` (50 lisensi terbaru milik pembeli) dan `/akun/pesanan/{reference}` menyertakan prop `license` (null bila order belum lunas). Kunci lisensi berstatus `revoked` dikirim sebagai `null`. Form produk admin menerima `activation_limit` (opsional, bilangan bulat 1 sampai 1000), `app_code` (opsional, slug maks 50) dan `license_edition` (`lite`/`pro`, wajib bila `app_code` diisi; dikosongkan otomatis bila `app_code` kosong).

## API lisensi aplikasi (Implemented, RTD-047, ADR 0006)

Route di `routes/api.php` (prefix `/api`, stateless, tanpa sesi dan CSRF). Semua error dibalas JSON walau klien tidak mengirim `Accept: application/json`.

### `POST /api/license/activate` (`api.license.activate`)
Dipanggil server aplikasi pembeli (Web School) saat aktivasi dan cek ulang mingguan. Tanpa autentikasi; kunci lisensi adalah kredensialnya.

Request (JSON atau form):

| Field | Aturan |
|---|---|
| `license_key` | wajib, string maks 40; huruf besar/kecil tidak dibedakan |
| `domain` | wajib, string maks 255; host website (`$request->getHost()`) |
| `app_url` | opsional, string maks 255 |
| `app_code` | opsional, slug maks 50; bila dikirim harus sama dengan `app_code` lisensi |
| `app_version` | opsional, string maks 30 |

Respons:

- `200 {"token": "<JWT>", "message": "Lisensi Web School Pro aktif untuk smpn1.sch.id."}`.
- `403 {"message": ...}`: kunci tidak dikenal, dicabut, atau milik aplikasi lain (pesan sama untuk ketiganya), atau kuota domain habis (pesan menyebut domain terdaftar).
- `422 {"message", "errors"}`: validasi gagal; `422 {"message": "Domain website tidak valid."}`.
- `429 {"message": ...}`: rate limit `license-activation`: 30/menit per IP dan 10/menit per kunci.
- `500`: private key belum dibuat (diperiksa `app:preflight`).

Token: JWT RS256, header `{"typ":"JWT","alg":"RS256","kid":<LICENSE_SIGNING_KEY_ID>}`; klaim `iss` (`APP_URL`), `aud` (domain persis seperti dikirim), `sub` (`licenses.public_id`), `app`, `edition` (`lite`/`pro`/null), `updates_until` (ISO 8601), `iat`, `nbf`, `exp` (30 hari), `jti`. Diverifikasi aplikasi dengan public key (kompatibel `firebase/php-jwt`).

Side effect: domain baru dicatat di `license_activations` bila kuota masih ada; domain yang sama hanya memperbarui `last_checked_at` dan tidak memakai kuota; domain uji coba tidak dicatat. Idempotent untuk domain yang sama.

### `GET /api/license/public-key` (`api.license.public-key`)
Public key PEM pasangan private key penanda tangan (`application/x-pem-file`, cache 1 jam, throttle 60/menit). Untuk dibundel di rilis aplikasi.

### Pelepasan domain
| Method | Path | Name | Akses | Keterangan |
|---|---|---|---|---|
| POST | `/akun/lisensi/{license}/upgrade` | `account.licenses.upgrade` | pemilik lisensi, email terverifikasi, throttle 10/menit | Upgrade Lite ke Pro (RTD-063): nominal = harga Pro dikurangi harga Lite saat ini (`LicenseUpgrader`), order `upgrade` + sesi Xendit, lalu redirect ke halaman bayar (Inertia 409). Tidak memenuhi syarat → kembali dengan flash `error`. Lisensi milik orang lain → 404 |
| POST | `/akun/lisensi/{license}/perpanjang` | `account.licenses.renew` | pemilik lisensi, email terverifikasi, throttle 10/menit | Perpanjangan masa update 1 tahun (RTD-069): nominal `products.renewal_price` (`LicenseRenewer`), hanya untuk lisensi aktif yang masa updatenya berakhir dalam 60 hari atau sudah lewat. Order `renewal` + sesi Xendit, lalu redirect ke halaman bayar. Tidak memenuhi syarat → flash `error`. Lisensi milik orang lain → 404 |
| POST | `/akun/lisensi/{license}/aktivasi/{activation}/lepas` | `account.licenses.activations.release` | pemilik lisensi, email terverifikasi, throttle 10/menit | Sekali per 30 hari per pembeli (`licensing.customer_release_cooldown_days`); gagal → error `activation`. Lisensi/aktivasi milik orang lain → 404 |
| POST | `/admin/licenses/{license}/activations/{activation}/release` | `admin.licenses.activations.release` | admin (gate `manage-licenses`), throttle 30/menit | Tanpa batas waktu |

Keduanya mencatat audit log `license.activation_released`. Prop lisensi di `/akun` dan `/admin/licenses` menyertakan `edition` dan `activations` (domain aktif).

## Akun pelanggan (Implemented, RTD-042)
Middleware `auth` + `noindex`. Pelanggan = user tanpa role.

| Method | Path | Name | Keterangan |
|---|---|---|---|
| GET | `/akun` | `account.dashboard` | Ringkasan akun (`Account/Dashboard`); butuh email terverifikasi (`verified`), bila belum → `/email/verify`. Menampilkan lisensi (RTD-044) dan riwayat pesanan (RTD-043) |
| GET | `/akun/profil` | `account.profile` | Ubah nama/email dan password (`Account/Profile`); bisa dibuka sebelum verifikasi agar email yang salah bisa diperbaiki |

## Auth (Implemented, RTD-032: Laravel Fortify)
Semua route memakai middleware `web` + `noindex`. Halaman dirender sebagai halaman Vue via Inertia.

| Method | Path | Name | Keterangan |
|---|---|---|---|
| GET | `/login` | `login` | Halaman masuk (`Auth/Login`) |
| POST | `/login` | `login.store` | `email`, `password`, `remember`; rate limit 5×/menit per email+IP (terlampaui: error validasi `email`, RTD-041); sukses → staf ke `/admin`, pelanggan ke `/akun` (atau URL yang dituju sebelumnya, RTD-042) |
| GET | `/register` | `register` | Form daftar pelanggan (`Auth/Register`, RTD-042) |
| POST | `/register` | `register.store` | `name`, `email` (disimpan huruf kecil, unik), `password`, `password_confirmation`; akun baru tanpa role; kirim email verifikasi → `/akun`; per IP maks 5×/menit dan 20×/jam |
| GET | `/email/verify` | `verification.notice` | Halaman "cek email" (`Auth/VerifyEmail`) |
| GET | `/email/verify/{id}/{hash}` | `verification.verify` | Tautan bertanda tangan dari email; throttle 6/menit → `/akun?verified=1` |
| POST | `/email/verification-notification` | `verification.send` | Kirim ulang tautan verifikasi; throttle 6/menit |
| PUT | `/user/profile-information` | `user-profile-information.update` | `name`, `email`; ganti email mengosongkan `email_verified_at` dan mengirim verifikasi baru |
| POST | `/logout` | `logout` | Keluar → `/` |
| GET | `/forgot-password` | `password.request` | Form lupa password |
| POST | `/forgot-password` | `password.email` | Kirim tautan reset; respons sama untuk email terdaftar/tidak; per IP maks 5×/menit dan 20×/jam (error validasi `email`, RTD-036) |
| GET | `/reset-password/{token}` | `password.reset` | Form password baru (`?email=`) |
| POST | `/reset-password` | `password.update` | `token`, `email`, `password`, `password_confirmation` → `/login`; per IP maks 10×/menit (RTD-036) |
| PUT | `/user/password` | `user-password.update` | Ganti password (login); `current_password`, `password`, `password_confirmation` |
| GET/POST | `/user/confirm-password` | `password.confirm` | Konfirmasi password; berlaku `AUTH_PASSWORD_TIMEOUT` detik (default 3 jam). Dipakai halaman keamanan dan semua route 2FA |
| GET | `/two-factor-challenge` | `two-factor.login` | Form kode 2FA setelah password benar (`Auth/TwoFactorChallenge`, tamu saja) |
| POST | `/two-factor-challenge` | `two-factor.login.store` | `code` (TOTP 6 digit) atau `recovery_code`; rate limit 5×/menit per sesi login (terlampaui: error validasi `code`, RTD-041); sukses → halaman awal sesuai role |
| POST | `/user/two-factor-authentication` | `two-factor.enable` | Buat secret (status menunggu konfirmasi). Butuh konfirmasi password |
| POST | `/user/confirmed-two-factor-authentication` | `two-factor.confirm` | `code` → 2FA aktif. Error di error bag `confirmTwoFactorAuthentication` |
| DELETE | `/user/two-factor-authentication` | `two-factor.disable` | Nonaktifkan / batalkan setup (UI menyembunyikan tombol nonaktif untuk admin) |
| POST | `/user/two-factor-recovery-codes` | `two-factor.regenerate-recovery-codes` | Buat ulang kode pemulihan |
| GET | `/user/two-factor-qr-code`, `/user/two-factor-secret-key`, `/user/two-factor-recovery-codes` | `two-factor.*` | Endpoint JSON bawaan Fortify; tidak dipakai UI (data dikirim sebagai prop halaman keamanan) |

Login staf yang 2FA-nya aktif diarahkan ke `/two-factor-challenge`; user baru dianggap login setelah kode benar.

Registrasi publik (`/register`) tidak aktif (404).

## Panel admin (Implemented, RTD-032)
Prefix `/admin`, name `admin.*`, middleware `auth` + `can:access-admin` (role `admin`/`editor`) + `noindex`. Tamu diarahkan ke `/login`; user tanpa role → 403. Otorisasi per aksi lewat Policy. Middleware `admin.2fa` (`EnsureAdminHasTwoFactor`): admin tanpa 2FA aktif diarahkan ke `/admin/akun/keamanan` untuk semua route admin kecuali halaman keamanan dan ganti password (RTD-033).

| Method | Path | Name | Role | Keterangan |
|---|---|---|---|---|
| GET | `/admin` | `admin.dashboard` | admin, editor | Ringkasan: angka artikel (terbit, +30 hari, draft, terjadwal), kategori, produk aktif/draft (admin saja, `null` untuk editor); 5 artikel terakhir diubah, 5 jadwal terbit terdekat, 5 kategori dengan artikel terbit terbanyak; `twoFactorEnabled` untuk saran 2FA (RTD-038) |
| GET | `/admin/articles` | `admin.articles.index` | admin, editor | `?q=` (judul), `?status=draft\|published\|scheduled`; 15 per halaman |
| GET/POST | `/admin/articles/create`, `/admin/articles` | `admin.articles.create/store` | admin, editor | Validasi `App\Http\Requests\Admin\ArticleRequest`; slug otomatis bila kosong; `author_id` = user login; `cover_image` hanya path hasil upload yang ada di disk |
| GET/PUT | `/admin/articles/{id}/edit`, `/admin/articles/{id}` | `admin.articles.edit/update` | admin, editor | `published_at` dibaca dalam `APP_DISPLAY_TIMEZONE`; terbit tanpa tanggal = sekarang |
| DELETE | `/admin/articles/{id}` | `admin.articles.destroy` | admin, editor | Hapus permanen |
| GET/POST/PUT/DELETE | `/admin/categories…` | `admin.categories.*` | admin, editor | Hapus kategori membuat artikelnya tanpa kategori |
| GET/POST/PUT/DELETE | `/admin/products…` | `admin.products.*` | admin | Harga integer rupiah 0 sampai 1.000.000.000; mata uang selalu `IDR` |
| POST | `/admin/uploads/images` | `admin.uploads.images` | admin, editor | JSON (multipart, field `image`). JPG/PNG/WebP maks 5 MB dan 6000 px per sisi; SVG/GIF ditolak. Diproses ulang dengan GD (EXIF dibuang, orientasi diperbaiki, sisi terpanjang maks 2000 px). Respons 201 `{path, url, width, height}`; 422 bila tidak valid; throttle 30/menit; tercatat di audit log `image.uploaded` (RTD-035) |
| GET | `/admin/audit-log` | `admin.audit-logs.index` | admin (gate `view-audit-log`) | Hanya baca. `?type=article\|category\|product\|user`, `?user=` (id staf); 30 per halaman, terbaru dulu (RTD-034) |
| GET | `/admin/akun/password` | `admin.account.password` | admin, editor | Form ganti password (submit ke `PUT /user/password`) |
| GET | `/admin/akun/keamanan` | `admin.account.security` | admin, editor | Pengaturan 2FA; di belakang `password.confirm`. Prop `setup` (QR SVG base64 + kunci) hanya saat menunggu konfirmasi; `recoveryCodes` hanya tepat setelah konfirmasi/buat ulang |

## Rilis dan unduhan (Implemented, RTD-064, ADR 0006)

| Method | Path | Name | Akses | Keterangan |
|---|---|---|---|---|
| GET | `/admin/products/{product}/releases` | `admin.products.releases.index` | admin (policy `update` produk) | Daftar rilis + form unggah (`Admin/Products/Releases`) |
| POST | `/admin/products/{product}/releases` | `admin.products.releases.store` | admin, throttle 10/menit | Multipart: `version` (wajib, maks 30, `[0-9A-Za-z.+-]`, unik per produk), `released_at` (tanggal, zona `app.display_timezone`), `notes` (Markdown, maks 20.000), `file` (ZIP, maks 200 MB; batas `upload_max_filesize` PHP juga berlaku). Audit log `release.created` |
| DELETE | `/admin/products/{product}/releases/{release}` | `admin.products.releases.destroy` | admin | Menghapus baris dan file asli. Audit log `release.deleted` |
| GET | `/akun/lisensi/{license}/unduh/{release}` | `account.licenses.download` | pemilik lisensi, email terverifikasi, throttle 10/menit | ZIP ber-watermark (`__RAKITIDE_LICENSE__` diganti `RKI-<licenses.public_id>`), nama `<slug produk>-<versi>.zip`. 404 bila lisensi milik orang lain; 403 bila lisensi dicabut, rilis milik produk lain, atau dirilis setelah `updates_until`. Setiap unduhan dicatat di `license_downloads` |

Prop lisensi di `/akun` dan `/akun/pesanan/{reference}` menyertakan `releases` (5 rilis terbaru produk: `version`, `releasedAt`, `fileSize`, `notesHtml`, `covered`, `downloadUrl` atau null). File di atas 200 MB ditambahkan dari server dengan `php artisan releases:add {slug} {versi} {path-zip} --notes= --date=`.


## Server MCP konten (Implemented, RTD-072, ADR 0008)

| Method | Path | Name | Akses | Keterangan |
|---|---|---|---|---|
| POST | `/mcp/konten` | `mcp.content` | header `Authorization: Bearer <token>` Sanctum ber-ability `content:draft` milik staf aktif (admin tanpa 2FA ditolak), throttle 60/menit per token | JSON-RPC MCP (`laravel/mcp`, transport HTTP). 401 tanpa token/token kedaluwarsa, 403 token bukan milik staf atau ability lain. GET/DELETE dibalas 405 |
| GET | `/admin/akun/token-ai` | `admin.account.ai-tokens.index` | staf, `password.confirm` | Daftar token aktif milik sendiri, token baru ditampilkan sekali (flash), contoh konfigurasi klien |
| POST | `/admin/akun/token-ai` | `admin.account.ai-tokens.store` | staf, `password.confirm`, throttle 10/menit | Body `name` (maks 50), `days` (30/60/90). Maks 5 token aktif per staf. Audit log `user.ai_token_created` |
| DELETE | `/admin/akun/token-ai/{token}` | `admin.account.ai-tokens.destroy` | staf, `password.confirm` | Hanya token sendiri (lain: 404). Audit log `user.ai_token_revoked` |

Isi server `App\Mcp\Servers\ContentServer`:
- **Instruksi server:** alur kerja singkat + isi `docs/15-CONTENT-STANDARD.md` (dibaca saat runtime; satu sumber). Resource `rakitide://standar-konten` berisi dokumen yang sama; prompt `tulis_artikel` (argumen `topik`, `kategori`, `pembaca`).
- **Tool baca:** `list_categories`, `search_articles` (`query`, `limit` maks 20; terbit dan draf), `get_article` (`article_id`; hanya artikel terbit atau draf MCP milik sendiri), `list_products` (produk aktif, termasuk deskripsi dan `currentPrice()`).
- **Tool tulis:** `upload_image` (`image_base64`, maks 5 MB, diproses `ImageUploader`), `create_article_draft`, `update_article_draft` (`article_id` + kolom yang berubah). Keduanya lewat `App\Services\Content\McpArticleDrafts`: status selalu `draft`, `published_at` kosong, `author_id` = pemilik token, `source=mcp`; divalidasi aturan `ArticleRequest` + `App\Support\ContentStandard`; pelanggaran dikembalikan sebagai error tool. Update hanya untuk draf MCP milik sendiri yang belum terbit. Audit log `article.mcp_created` / `article.mcp_updated`.
- Tidak ada tool untuk menerbitkan, menghapus, atau data selain artikel. Asal artikel (`source`) hanya terlihat di admin (`/admin/articles?source=mcp`, badge "AI"), tidak pernah di halaman publik.
- Connector claude.ai web dan ChatGPT (OAuth/Passport) masih `Planned` (ADR 0008 tahap 2).
