# Completed

Tambahkan task hanya setelah Definition of Done terpenuhi dan verifikasi benar-benar dilakukan.

## RTD-074: Alamat pengelola situs di Kontak dan dokumen hukum

- Owner/agent: Claude Code (2026-12-14), permintaan pemilik produk untuk melengkapi identitas pengelola (persiapan pengajuan ulang payment gateway)
- Branch: `feat/RTD-074-site-owner-address`
- Scope: env `SITE_ADDRESS` (`config('site.contact.address')`); halaman `/kontak` menampilkan alamat (fallback `SITE_CITY`); Syarat & Ketentuan dan Kebijakan Privasi menyebut "dikelola oleh {nama}, beralamat di {alamat}" bila diisi; tanggal `updated` kedua dokumen diperbarui.
- Non-goals: alamat di footer, data bisnis lain (NPWP/NIB).

Verifikasi:
- `php artisan test --compact tests/Feature/LegalPagesTest.php`: 7 passed (91 assertions), termasuk test alamat baru.
- `vendor/bin/pint --dirty`, `npm run build` berhasil.

## RTD-072: Server MCP untuk draf artikel dari AI + standar konten

- Owner/agent: Claude Code (2026-12-12), ADR 0008 `Accepted` dengan koreksi pemilik produk: halaman publik tidak boleh menunjukkan artikel dibuat AI
- Branch: `feat/RTD-072-mcp-ai-drafts`
- Scope: `laravel/mcp` v1.4.0 + `laravel/sanctum` v4.5.0 (dipasang pemilik produk); `POST /mcp/konten` (`ContentServer`: 7 tool, resource standar konten, prompt `tulis_artikel`, instruksi dari `docs/15`); `McpArticleDrafts` (selalu draf, atas nama pemilik token, audit log); `ContentStandard` (aturan [cek otomatis]); token AI di `/admin/akun/token-ai` (ability `content:draft`, 30/60/90 hari, maks 5, `password.confirm`, audit log); kolom `articles.source`/`source_client` + filter/badge di admin saja; guard sesi Sanctum dimatikan.
- Non-goals: OAuth/Passport untuk claude.ai web dan ChatGPT (RTD-073), tombol "Tulis dengan AI" di editor, penerbitan oleh AI.

Verifikasi:
- `php artisan test --compact`: 240 passed (1685 assertions), termasuk `tests/Feature/Mcp/ContentStandardTest.php` (4), `tests/Feature/Mcp/ContentServerTest.php` (8: auth 401/403 lewat HTTP, instruksi server, draf paksa, validasi standar, batas update, akses draf orang lain, upload gambar, halaman publik tanpa jejak AI), `tests/Feature/Admin/AiTokenTest.php` (6).
- `vendor/bin/pint --dirty`, `npm run build` (client + SSR) berhasil; `php artisan migrate` lokal berhasil; route MCP tetap terdaftar setelah `route:cache` (401 tanpa token).
- Belum diuji: koneksi klien MCP sungguhan (Claude Code/Desktop, Gemini CLI) ke staging.

## RTD-071: Skrip instalasi Web School di VPS + artikel panduan

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-12)
- Repo: `web-school` PR khoirul-mustofa/web-school#4 ke `dev`; catatan task di `webku` branch `docs/RTD-071-vps-install-guide`
- Scope: `install-vps.sh` di root paket rilis (Ubuntu 22.04/24.04, Debian 12/13): pasang Nginx + PHP-FPM (8.2 sampai 8.4, PPA ondrej untuk Ubuntu 22.04) + MariaDB, buat database/user acak, salin aplikasi ke `/var/www/DOMAIN`, izin tulis hanya `storage`, `bootstrap/cache`, `public/storage`, `.env`; vhost Nginx; `ufw` bila aktif; SSL certbot opsional; kredensial di `/root/web-school-DOMAIN.txt` (0600). Instalasi lanjut lewat installer web yang sudah ada. `panduan_instalasi.txt` dapat bagian D (VPS) + update/troubleshooting VPS. Draf artikel RakitIde di `web-school/docs/artikel/cara-install-web-school-di-vps.md` (diisi manual lewat `/admin/articles`).
- Non-goals: Docker image, dukungan Apache/panel hosting, CentOS/AlmaLinux, skrip update otomatis.

Verifikasi:
- `bash -n install-vps.sh` lolos (shellcheck tidak terpasang).
- Container `ubuntu:24.04` dengan paket `web-school-3.0.1.zip` + skrip, `--no-ssl --yes`: exit 0; `/` dan `/admin` redirect ke `/install`; halaman syarat server 12 hijau 0 merah, izin folder 6 hijau 0 merah; `/.env` 404; user database baru bisa login; PHP-FPM `memory_limit` 256M, `upload_max_filesize` 50M; jalankan ulang ditolak karena folder sudah berisi.
- Belum diuji: SSL certbot (butuh domain publik), Ubuntu 22.04 dan Debian.

## RTD-070: Obfuscation file penjaga lisensi Web School

- Owner/agent: Claude Code (2026-12-12), ADR 0007, disetujui pemilik produk ("yasudah tidak apa gunakan Obfuscation", 2026-12-12)
- Repo: `web-school` (PR khoirul-mustofa/web-school#3 ke `dev`); ADR dan catatan di `webku`
- Scope: `scripts/obfuscate.cnf` + `scripts/build-release.sh` menjalankan YAK Pro - Po (MIT) atas `LicenseService`, `VerifyLicense`, `LockAdminWithoutLicense` saat membuat paket; nama class/namespace/method/properti/konstanta utuh, yang diacak variabel lokal + alur + urutan statement; string literal (penanda watermark) tidak diacak; build gagal bila tool tidak ada; versi 3.0.1.
- Non-goals: enkripsi sungguhan (ionCube), obfuscation seluruh aplikasi, memindahkan fitur Pro ke server.

Verifikasi:
- Paket `web-school-3.0.1.zip` (16 MB): penanda watermark di 4 file, 3 file di-obfuscate, tanpa `.env`/`tests`.
- File teracak dipasang sementara lalu `phpunit tests/Feature/LicenseServiceTest.php`: 11 lulus (perilaku identik), file asli dikembalikan; `php -l` tiap file lolos.

## RTD-005: Perbarui CLAUDE.md agar sesuai repository

- Owner/agent: Claude Code
- Branch: `docs/RTD-005-claude-md`
- Tanggal selesai: 2026-12-10
- Scope: tulis ulang `CLAUDE.md` dengan rujukan dokumen yang benar, perintah pengembangan, keadaan stack aktual, alur task, dan ringkasan arsitektur target.
- Non-goals: mengubah `AGENTS.md`, kode aplikasi, atau format kode skeleton.
- File berubah: `CLAUDE.md`, `docs/task/BACKLOG.md`, `docs/task/COMPLETED.md`.

Acceptance criteria:
- [x] Semua path yang dirujuk `CLAUDE.md` benar-benar ada (diverifikasi dengan pengecekan file satu per satu).
- [x] Perintah test terdokumentasi dan berjalan: `php artisan test`: 2 passed (2 assertions).
- [x] Stack ditulis sesuai `composer.json`/`package.json` (Vue ditandai belum terpasang).

Verifikasi:
- `php artisan test`: PASS, 2 test.
- `vendor/bin/pint --test`: FAIL pada 4 file skeleton bawaan (sudah ada sebelum task ini); dicatat sebagai `RTD-006`.

Risiko / tindak lanjut:
- `RTD-006`: format Pint pada file skeleton.
- `CLAUDE.md` dan `AGENTS.md` sebagian tumpang tindih; jika `AGENTS.md` berubah, tinjau `CLAUDE.md`.

## RTD-006: Rapikan format kode skeleton dengan Pint

- Owner/agent: Claude Code
- Branch: `chore/RTD-006-pint-format` (dibuat dari `docs/RTD-005-claude-md`; merge setelah RTD-005)
- Tanggal selesai: 2026-12-10
- Scope: jalankan `vendor/bin/pint` pada file bawaan skeleton.
- Non-goals: perubahan perilaku atau konfigurasi Pint.
- File berubah: `app/Models/User.php`, `bootstrap/providers.php`, `config/auth.php`, `database/factories/UserFactory.php` (hanya import/FQCN), `CLAUDE.md`, `docs/task/BACKLOG.md`, `docs/task/COMPLETED.md`.

Acceptance criteria:
- [x] `vendor/bin/pint --test` lulus.

Verifikasi:
- `vendor/bin/pint --test`: PASS.
- `php artisan test`: PASS, 2 test (2 assertions).

## RTD-038: Desain ulang tampilan dashboard admin

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11)
- Branch: `feat/RTD-038-admin-dashboard-redesign`
- Tanggal selesai: 2026-12-11
- Scope: layout admin baru (sidebar ber-ikon dan berkelompok, drawer mobile, menu akun), command palette `Ctrl K`, dashboard dengan KPI + pembanding, artikel terakhir diubah, jadwal terbit, kategori teratas, saran 2FA. Logika status artikel dipindah ke `Article::publicationState()` dan scope `scheduled()`.
- Non-goals: dark mode, sidebar collapsible, grafik tren, pencarian lintas entitas, perubahan halaman publik.
- Referensi: pola dashboard SaaS (Linear, Vercel, Stripe, Supabase) dari ulasan AdminLTE, saasui.design, dan panduan sidebar/command palette.

Acceptance criteria:
- [x] Navigasi sidebar ber-ikon dengan penanda halaman aktif; menu produk hanya untuk admin
- [x] Command palette bisa dibuka dengan keyboard dan mencari artikel
- [x] Dashboard menampilkan angka dengan konteks, daftar kerja, dan empty state
- [x] Mobile: bar atas + drawer, kartu KPI 2 kolom, tanpa overflow horizontal

Verifikasi:
- `php artisan test`: 82 test lulus (3 test dashboard baru); `vendor/bin/pint`: lulus; `npm run build`: sukses.
- Browser (1440px dan 390px): dashboard, command palette (cari "laravel" → daftar artikel terfilter), drawer mobile, menu akun, halaman Artikel; console tanpa error/warning.

Risiko / tindak lanjut:
- Token warna masih `Proposed` (RTD-004); sidebar gelap perlu diselaraskan saat desain FigCraft disetujui.

## RTD-034: Audit log tindakan admin

- Owner/agent: Claude Code
- Branch: `feat/RTD-034-audit-log`
- Tanggal selesai: 2026-12-11
- Scope: tabel `audit_logs` + model `AuditLog` (`record()`, `recordChanges()`, `diff()`); pencatatan di controller artikel/kategori/produk (satu transaksi dengan perubahan), `app:create-staff` (staf baru, perubahan role), aksi Fortify ganti/reset password, listener event 2FA Fortify; halaman `/admin/audit-log` (admin saja) dengan filter jenis dan staf; morph map.
- Perbaikan ikutan: menyimpan form artikel tanpa mengubah waktu terbit dulu memotong detik `published_at` (input `datetime-local` tanpa detik) sehingga tercatat sebagai perubahan palsu. `ArticleRequest::publishedAt()` kini mempertahankan nilai lama bila menitnya sama.
- Non-goals: log login berhasil/gagal, retensi/pruning, ekspor, halaman manajemen user.

Acceptance criteria:
- [x] Buat/ubah/hapus artikel, kategori, produk tercatat (siapa, kapan, apa, kolom yang berubah)
- [x] Perubahan role tercatat, termasuk dari CLI
- [x] Nilai rahasia (password, secret 2FA) tidak pernah masuk log
- [x] Hanya admin yang bisa melihat; tidak ada route ubah/hapus

Verifikasi:
- `php artisan test`: 90 test lulus (7 test audit log + 1 regresi `published_at`; test regresi terbukti gagal sebelum perbaikan); `vendor/bin/pint`: lulus; `npm run build`: sukses.
- Browser (1440px dan 390px): ubah judul artikel, log tampil dengan 1 kolom berubah, rincian `<details>`, filter; console tanpa error/warning.

Risiko / tindak lanjut:
- Tabel tumbuh terus; perlu kebijakan retensi (`Planned`).
- IP staf adalah data pribadi; batasi akses DB dan cantumkan di kebijakan privasi bila dibutuhkan.

## RTD-039: Editor visual untuk isi artikel dan deskripsi produk

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11)
- Branch: `feat/RTD-039-markdown-editor`
- Tanggal selesai: 2026-12-11
- Scope: ADR 0003 (Accepted), komponen `MarkdownEditor.vue` (Tiptap v3, MIT) di form artikel dan produk, helper `App\Support\Markdown` (GFM), gaya konten untuk tabel/gambar/daftar centang/`h4`/`hr`, ikon toolbar.
- Perbaikan ikutan: layout admin memicu hydration mismatch saat SSR aktif (Teleport command palette dirender di server). Teleport kini dipasang setelah mount.
- Non-goals: upload gambar (RTD-035), pewarnaan sintaks di halaman publik, kolaborasi realtime.

Acceptance criteria:
- [x] Penulis bisa memformat teks tanpa mengetik simbol Markdown
- [x] Isi tetap disimpan sebagai Markdown; render server tetap meng-escape HTML dan membuang link tidak aman
- [x] Tabel, daftar centang, coret, blok kode, gambar, dan tautan tampil sama di editor dan halaman publik
- [x] Ada jalan keluar ke Markdown mentah; tanpa JS/SSR tampil textarea

Verifikasi:
- `php artisan test`: 92 test lulus (2 test baru `MarkdownTest`); `vendor/bin/pint`: lulus; `npm run build`: sukses (chunk editor 230 kB gzip, hanya di form admin).
- Browser dengan SSR aktif (1440px dan 390px): menulis paragraf tebal, subjudul, daftar centang, blok kode bash, tabel; tautan `javascript:` ditolak; Ctrl+K membuka panel tautan; simpan lalu halaman publik merender sama; Mode Markdown menampilkan Markdown yang benar; tanpa hydration mismatch dan tanpa scroll horizontal.

Risiko / tindak lanjut:
- Simpan pertama artikel lama lewat editor bisa menormalkan format Markdown (isi sama), terlihat di diff audit log.
- Gambar via URL eksternal: pertimbangkan membatasi ke domain sendiri setelah RTD-035.

## RTD-035: Upload gambar konten dan sampul artikel

- Owner/agent: Claude Code
- Branch: `feat/RTD-035-image-upload`
- Tanggal selesai: 2026-12-11
- Scope: endpoint `POST /admin/uploads/images` + `App\Support\ImageUploader` (re-encode GD, buang EXIF, perbaiki orientasi, batasi 2000 px); upload dari editor (tombol, paste, drag & drop); kolom `articles.cover_image` + `CoverImageField`; sampul di kartu, halaman artikel, `og:image`, dan JSON-LD `image`; terjemahan validasi file.
- Non-goals: pustaka media, sampul produk, pembersihan file yatim, CDN/object storage.

Acceptance criteria:
- [x] Upload tervalidasi MIME, ukuran, dan dimensi; SVG dan file palsu ditolak
- [x] Gambar bisa disisipkan dari editor tanpa menulis URL
- [x] Sampul artikel tampil di situs dan pratinjau media sosial

Verifikasi:
- `php artisan test`: 100 test lulus (8 test upload, termasuk path traversal pada `cover_image` yang sebelumnya menghasilkan 500 dan kini ditolak 422); `vendor/bin/pint`: lulus; `npm run build`: sukses.
- Browser (SSR aktif): unggah sampul, unggah gambar dari panel, drop, dan paste ke editor; deskripsi kosong ditolak; simpan; sampul tampil di daftar artikel publik.

Risiko / tindak lanjut:
- File yang diunggah tetapi tidak jadi dipakai tetap tersimpan (`Planned`: pembersihan berkala).
- Server production wajib `storage:link`, ekstensi `gd` + `exif`, dan batas upload ≥ 5 MB.

## RTD-040: Sidebar admin yang bisa diciutkan

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11)
- Branch: `feat/RTD-040-collapsible-sidebar`
- Tanggal selesai: 2026-12-11
- Scope: mode rail ikon untuk sidebar desktop (tombol + `Ctrl+\`), tooltip, menu akun di samping, preferensi di cookie yang dibaca server (prop `adminSidebarCollapsed`), area konten `max-w-7xl`.
- Non-goals: dark mode, sidebar yang bisa diubah lebarnya, preferensi per akun di database.

Acceptance criteria:
- [x] Sidebar bisa diciutkan dan dibentangkan lagi; area tengah lebih lega
- [x] Pilihan bertahan setelah pindah halaman dan reload, tanpa kedip (SSR)
- [x] Navigasi tetap aksesibel di mode rail (label sr-only, tooltip saat fokus)

Verifikasi:
- `php artisan test`: 101 test lulus (1 test cookie tidak terenkripsi); `vendor/bin/pint`: lulus; `npm run build`: sukses.
- Browser dengan SSR (1440px dan 390px): ciutkan, tooltip, reload tetap 72 px, menu akun di samping rail, `Ctrl+\` membentangkan, drawer mobile tidak terpengaruh; console tanpa error.

## RTD-037: Redirect 301 saat slug artikel/produk berubah

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11)
- Branch: `feat/RTD-037-slug-redirects`
- Tanggal selesai: 2026-12-11
- Scope: tabel `slug_redirects`, trait `HasSlugRedirects` pada `Article` dan `Product`, fallback 301 di `articles.show` dan `products.show`, hint form admin.
- Non-goals: redirect kategori, halaman admin untuk mengelola redirect manual, redirect URL selain slug.

Acceptance criteria:
- [x] URL lama mengarah (301) ke URL baru, juga setelah slug berubah berkali-kali (tanpa rantai)
- [x] Slug lama yang dipakai lagi oleh konten lain menampilkan konten itu, bukan redirect
- [x] Konten yang disembunyikan/dihapus tetap 404; redirect-nya ikut terhapus saat dihapus
- [x] Redirect artikel dan produk terpisah per tipe

Verifikasi:
- `php artisan test`: 107 test lulus (6 test baru di `tests/Feature/SlugRedirectTest.php`); `vendor/bin/pint`: lulus; `npm run build`: sukses.

## RTD-036: Rate limit lupa password per IP

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11)
- Branch: `feat/RTD-036-password-reset-throttle`
- Tanggal selesai: 2026-12-11
- Scope: middleware `App\Http\Middleware\ThrottleGuestAuthRequests` di `fortify.middleware`; `POST /forgot-password` 5×/menit + 20×/jam per IP, `POST /reset-password` 10×/menit per IP; pesan `passwords.ip_throttled`.
- Non-goals: CAPTCHA, throttle login/2FA (sudah ada; tampilan 429 dicatat sebagai RTD-041).

Acceptance criteria:
- [x] Satu IP tidak bisa mengirim email reset ke banyak alamat tanpa batas (per menit dan per jam)
- [x] Percobaan token reset per IP dibatasi
- [x] Pesan tidak membocorkan email terdaftar; IP lain tidak terdampak

Verifikasi:
- `php artisan test`: 110 test lulus (3 test baru di `tests/Feature/Auth/AuthenticationTest.php`); `vendor/bin/pint`: lulus.

## RTD-041: Throttle login dan 2FA tampil sebagai pesan di form

- Owner/agent: Claude Code (ditemukan saat RTD-036, 2026-12-11)
- Branch: `fix/RTD-041-throttle-form-errors`
- Tanggal selesai: 2026-12-11
- Scope: `ThrottleRequestsException` pada `login.store` dan `two-factor.login.store` (request non-JSON) dirender sebagai redirect balik dengan error validasi `auth.throttle` (`bootstrap/app.php`). Batas tidak berubah.
- Non-goals: mengubah angka limit; throttle endpoint JSON (upload) tetap 429.

Acceptance criteria:
- [x] Login yang terkena limit menampilkan "Terlalu banyak percobaan masuk. Coba lagi dalam N detik." di field email, bukan halaman 429
- [x] Hal yang sama untuk tantangan 2FA (field `code`/`recovery_code`)

Verifikasi:
- `php artisan test`: 110 test lulus (2 test throttle diperbarui); `vendor/bin/pint`: lulus.

## RTD-001: Validasi keputusan produk dan model lisensi

- Owner/agent: pemilik produk (keputusan), Claude Code (pencatatan)
- Tanggal selesai: 2026-12-11
- Hasil: `docs/adr/0004-model-lisensi-checkout-dan-refund.md` (Accepted): sekali bayar + update 1 tahun, batas aktivasi per produk, wajib akun terverifikasi, refund manual 7 hari. Pajak, mata uang, dan metode pembayaran masih sementara (IDR, harga final).

## RTD-042: Akun pelanggan (registrasi, verifikasi email, halaman akun)

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11; keputusan di ADR 0004)
- Branch: `feat/RTD-042-customer-accounts`
- Tanggal selesai: 2026-12-11
- Scope: Fortify `registration`, `emailVerification`, `updateProfileInformation`; `CreateNewUser`, `UpdateUserProfileInformation`; `User implements MustVerifyEmail`; `LoginResponse` per role; `/akun` dan `/akun/profil`; halaman `Auth/Register`, `Auth/VerifyEmail`, `Account/*`, `AccountLayout`; header publik (Masuk/Akun); email auth berbahasa Indonesia; throttle registrasi per IP (`ThrottleGuestAuthRequests`, sebelumnya `ThrottlePasswordResetRequests`).
- Non-goals: order, pembayaran, lisensi (RTD-043/044), hapus akun, login sosial, 2FA pelanggan.

Acceptance criteria:
- [x] Pengunjung bisa daftar; akun baru tanpa role dan belum terverifikasi; email verifikasi terkirim
- [x] `/akun` butuh email terverifikasi; tautan verifikasi mengaktifkan akun
- [x] Login: staf ke `/admin`, pelanggan ke `/akun`; pelanggan di `/admin` 403
- [x] Ganti email mewajibkan verifikasi ulang; ganti password berjalan
- [x] Registrasi di-throttle per IP; role tidak bisa disisipkan dari form

Verifikasi:
- `php artisan test`: 119 test lulus (10 test baru di `tests/Feature/Auth/CustomerAccountTest.php`); `vendor/bin/pint`: lulus; `npm run build`: sukses.
- Browser dengan SSR: daftar → halaman cek email → tautan dari log email (teks Indonesia) → `/akun`; ganti email di `/akun/profil` (390 px) memunculkan peringatan belum terverifikasi; tanpa overflow; console tanpa error. User uji dihapus setelahnya.

## RTD-043: Order dan checkout Xendit

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11; ADR 0005)
- Branch: `feat/RTD-043-xendit-checkout`
- Tanggal selesai: 2026-12-11
- Scope: tabel `orders` dan `payment_webhook_events`, `XenditClient` (Payment Sessions), `OrderPaymentService`, checkout dari halaman produk, webhook terverifikasi, halaman pesanan pelanggan, daftar pesanan admin, event `OrderPaid`.
- Non-goals: lisensi (RTD-044), refund (RTD-045), rekonsiliasi terjadwal (RTD-046), keranjang multi-produk, kupon.

Acceptance criteria:
- [x] Order dibuat server dengan nominal dari database; sesi Xendit dibuat server-side
- [x] Webhook diverifikasi token + status diambil ulang dari API Xendit; cocok reference/amount/currency
- [x] Idempotent: webhook ganda, retry, replay, urutan terbalik, event terlambat
- [x] Redirect browser bukan bukti bayar; halaman pesanan hanya untuk pemilik

Verifikasi:
- `php artisan test`: 135 test lulus (16 baru di `CheckoutTest` dan `XenditWebhookTest`, API Xendit di-fake); `vendor/bin/pint`: lulus; `npm run build`: sukses.
- Browser dengan SSR: "Masuk untuk membeli" → login → kembali ke produk → "Beli sekarang" tanpa secret key menampilkan pesan rapi, order `failed` tampil di akun dan di `/admin/orders`; console tanpa error. Data uji dihapus.
- **Belum diuji ke Xendit sungguhan:** `.env` lokal baru berisi public key; butuh `XENDIT_SECRET_KEY` dan `XENDIT_WEBHOOK_TOKEN`.

## RTD-044: Penerbitan dan halaman lisensi

- Owner/agent: Claude Code (lanjutan RTD-043, 2026-12-11; ADR 0004)
- Branch: `feat/RTD-044-license-issuance`
- Tanggal selesai: 2026-12-11
- Scope: kolom `products.activation_limit` dan field di form produk, tabel `licenses`, `LicenseIssuer` yang dipanggil dalam transaksi pelunasan order, lisensi di `/akun` dan halaman pesanan (salin kunci), daftar lisensi admin `/admin/licenses` dengan kunci tersamar.
- Non-goals: API aktivasi perangkat (RTD-047), pencabutan lisensi lewat refund (RTD-045), perpanjangan masa update, email notifikasi lisensi.

Acceptance criteria:
- [x] Lisensi terbit hanya untuk order yang terverifikasi lunas, tepat satu per order (webhook ganda aman)
- [x] Masa update 1 tahun sejak pembayaran; batas aktivasi disalin dari produk saat terbit
- [x] Pembeli hanya melihat lisensinya sendiri; kunci lisensi yang dicabut tidak ditampilkan
- [x] Daftar lisensi admin khusus role admin, kunci tersamar, bisa dicari dengan kunci lengkap

Verifikasi:
- `php artisan test`: 141 test lulus (5 baru di `tests/Feature/LicenseTest.php`, 1 di `ProductManagementTest`, assertion lisensi di `XenditWebhookTest`); `vendor/bin/pint`: lulus; `npm run build`: sukses; migration dijalankan di MySQL lokal.
- Browser dengan SSR: pembeli uji dengan order lunas melihat kartu lisensi di `/akun` dan di detail pesanan (390 px, tanpa overflow, tombol Salin berubah jadi "Tersalin"); `/admin/licenses` (1280 px) menampilkan kunci tersamar; console tanpa error. Data uji dihapus.

## RTD-049: Deploy staging ke hosting cPanel

- Owner/agent: Claude Code (diminta pemilik produk, 2026-12-11)
- Branch: `chore/RTD-049-staging-deploy`
- Tanggal selesai: 2026-12-11
- Scope: pasang aplikasi di `rakitide.my.id` sebagai staging (keputusan pemilik produk: staging tidak diindeks, tanpa SSR dulu, email lewat cPanel, database dibuat lewat cPanel API), cron scheduler dan queue, skrip `scripts/deploy-staging.sh`, dokumentasi `docs/10`.
- Non-goals: SSR (RTD-050), backup/monitoring (RTD-051), kunci Xendit, production.

Acceptance criteria:
- [x] Halaman publik, `robots.txt` (`Disallow: /`), sitemap, login, dan 404 merespons benar lewat HTTPS
- [x] Migration berjalan di MySQL server; rahasia (DB, SMTP, `APP_KEY`) hanya di `.env` server, tidak pernah dicetak
- [x] SMTP terbukti mengirim email (email uji masuk ke kotak `noreply@`)
- [x] Deploy berikutnya bisa diulang dengan satu skrip

Verifikasi:
- `curl`: `/`, `/robots.txt`, `/artikel`, `/produk`, `/login`, `/sitemap.xml` 200; halaman tidak ada 404; cookie sesi `secure; httponly`.
- Browser: beranda ter-render (tanpa SSR), aset 200, console tanpa error.
- `storage/logs` server kosong setelah pengecekan.


## RTD-055: Email konfirmasi pembelian dengan kunci lisensi

- Owner/agent: Claude Code (disetujui pemilik produk, 2026-12-11)
- Branch: `feat/RTD-055-purchase-email`
- Tanggal selesai: 2026-12-11
- Scope: listener `SendOrderPaidNotification` pada event `OrderPaid` mengirim `OrderPaidNotification` (mail, queue, `afterCommit`) berisi ringkasan order, kunci lisensi, masa update, batas aktivasi, dan tautan halaman pesanan.
- Non-goals: email order kedaluwarsa/gagal, email refund (ikut RTD-045), template email bermerek khusus.

Acceptance criteria:
- [x] Pembeli menerima tepat satu email saat order lunas, walau webhook/sinkron datang berulang
- [x] Email memuat kunci lisensi aktif; lisensi yang sudah dicabut saat email dibuat tidak ikut terkirim
- [x] Order yang tidak lunas tidak mengirim email
- [x] Email dikirim lewat queue sehingga webhook tetap cepat

Verifikasi:
- `php artisan test`: 144 test lulus (3 baru di `tests/Feature/OrderPaidNotificationTest.php`); `vendor/bin/pint`: lulus.
- Email contoh dirender lokal (tanpa menulis database): teks Bahasa Indonesia, kunci lisensi, waktu WIB, tombol "Lihat pesanan".

## RTD-046: Rekonsiliasi order tertunda

- Owner/agent: Claude Code (disetujui pemilik produk, 2026-12-11)
- Branch: `feat/RTD-046-reconcile-orders`
- Tanggal selesai: 2026-12-11
- Scope: command `orders:reconcile` terjadwal tiap 10 menit; sinkron order `pending` dari API Xendit lewat `OrderPaymentService`; order tanpa sesi yang lewat `expires_at` ditandai `expired` (`OrderPaymentService::expireWithoutSession()`).
- Non-goals: sinkron ulang order `expired`/`failed`, notifikasi admin saat rekonsiliasi gagal (ikut monitoring RTD-051).

Acceptance criteria:
- [x] Order lunas yang webhooknya hilang menjadi `paid`, lisensi terbit, dan email terkirim lewat jalur yang sama dengan webhook
- [x] Order yang baru dibuat (kurang dari 10 menit) dan order non-pending tidak dicek
- [x] Error API pada satu order tidak menghentikan order lain; command keluar dengan status gagal dan mencatat log
- [x] Order tanpa sesi Xendit hanya kedaluwarsa setelah `expires_at`

Verifikasi:
- `php artisan test`: 3 test baru di `tests/Feature/ReconcilePendingOrdersTest.php` lulus; `php artisan schedule:list` menampilkan `*/10 * * * * orders:reconcile`.

## RTD-045: Refund manual 7 hari

- Owner/agent: Claude Code (disetujui pemilik produk, 2026-12-11; kebijakan di ADR 0004)
- Branch: `feat/RTD-045-manual-refund`
- Tanggal selesai: 2026-12-11
- Scope: halaman detail order admin `/admin/orders/{reference}`, aksi refund (gate `refund-orders`, admin saja) lewat `OrderPaymentService::refund()`: status `refunded`, `refunded_at`, `refund_reason`, lisensi dicabut (`LicenseIssuer::revokeFor()`), audit log `order.refunded`, email `OrderRefundedNotification`; alert refund di halaman pesanan pembeli; filter "Pesanan" di audit log.
- Non-goals: Refund API Xendit (dana dikembalikan manual di dashboard), form pengajuan refund oleh pembeli, refund sebagian.

Acceptance criteria:
- [x] Admin mencatat refund order lunas; lisensi dicabut, audit log dan email pembeli tercatat dalam alur yang sama
- [x] Editor dan pelanggan ditolak (403); order tidak lunas atau sudah di-refund tidak bisa di-refund lagi
- [x] Webhook lunas yang terlambat tidak membatalkan refund
- [x] Batas 7 hari tampil; lewat batas memunculkan peringatan

Verifikasi:
- `php artisan test`: 152 test lulus (5 baru di `tests/Feature/OrderRefundTest.php`); `vendor/bin/pint`: lulus; `npm run build`: sukses; migration dijalankan di MySQL lokal.
- Browser (SSR, data uji sementara lalu dihapus): detail order 1280 px, refund dengan dialog konfirmasi, status Dikembalikan dan lisensi Dicabut di 390 px, entri audit log tertaut ke order; console tanpa error. Judul halaman diganti "Detail pesanan" karena reference panjang meluap di 390 px.

## RTD-050: SSR di hosting staging

- Owner/agent: Claude Code (disetujui pemilik produk, 2026-12-11)
- Branch: `chore/RTD-050-ssr-hosting`
- Tanggal selesai: 2026-12-11
- Scope: bundel SSR mandiri (`ssr.noExternal`), server SSR di Unix socket berizin 600 (`INERTIA_SSR_SOCKET`), Laravel memakai socket lewat `CURLOPT_UNIX_SOCKET_PATH`, penjaga proses `scripts/ssr-supervise.sh` (cron tiap menit + restart saat deploy), panel admin tanpa SSR, peringatan SSR di deploy.
- Non-goals: hosting production (RTD-002), monitoring eksternal (RTD-051).

Acceptance criteria:
- [x] Halaman publik terkirim sebagai HTML ter-render (`data-server-rendered`) di staging
- [x] Proses SSR stabil di hosting: bertahan setelah SSH ditutup; mati lalu hidup lagi otomatis dalam 1 menit lewat cron
- [x] Health check: `GET /health` lewat socket dipakai penjaga; deploy memperingatkan bila beranda tidak ter-render SSR
- [x] Akun lain di server tidak bisa memanggil server SSR (socket `srw-------`, bukan port TCP)

Verifikasi:
- `php artisan test`: 154 test lulus (2 baru di `tests/Feature/SsrTest.php`); `vendor/bin/pint`: lulus.
- Staging: `/`, `/artikel`, `/produk`, `/login`, `/register` mengandung `data-server-rendered`; proses Node ~77 MB; setelah `kill`, cron menyalakan ulang dalam 21 detik; log Laravel tanpa error baru.
- Catatan: saat menambah cron, `crontab -l | ... | crontab -` di server mengosongkan crontab; dipulihkan dari daftar yang tercatat sebelumnya (cron mati sekitar 1 menit). Ubah crontab server lewat file (`crontab file`), lalu cek dengan `crontab -l`.

## RTD-051: Backup dan monitoring staging

- Owner/agent: Claude Code (keputusan pemilik produk, 2026-12-11: backup di server + salin ke PC, monitoring lewat GitHub Actions)
- Branch: `chore/RTD-051-backup-monitoring`
- Tanggal selesai: 2026-12-11
- Scope: command `app:backup` terjadwal 02.00 WIB (dump MySQL gzip + arsip `storage/app/public`, rotasi 14 hari), `scripts/pull-backups.sh`, workflow `.github/workflows/uptime.yml` (tiap 15 menit), prosedur restore di `docs/10`.
- Non-goals: backup ke cloud, pemantauan umur backup dan error aplikasi, monitoring production.

Acceptance criteria:
- [x] Backup database + `storage/app/public` terjadwal, di luar document root, izin 700/600
- [x] Pernah diuji restore: dump staging disalin dengan `pull-backups.sh` lalu di-restore ke database lokal sementara (17 tabel; 6 artikel, 4 produk, 11 order, 1 lisensi, sama dengan staging), lalu dihapus
- [x] Uptime check: workflow dijalankan manual dan lulus (`/`, `/login`, `/sitemap.xml` 200, beranda ter-render SSR)

Verifikasi:
- `php artisan test`: 156 test lulus (2 baru di `tests/Feature/BackupDatabaseTest.php`).
- Lokal (MySQL): backup sukses; backup lama dihapus dan file lain tidak tersentuh; restore identik.
- Staging: `app:backup` menghasilkan `db-*.sql.gz` (19 KB) dan `uploads-*.tar.gz` di `/home/rakitide/backups`; `schedule:list` menampilkan `0 19 * * *` UTC (02.00 WIB).

## RTD-058: Halaman hukum, kontak, dan bagian kepercayaan di beranda

- Owner/agent: Claude Code (2026-12-12)
- Branch: `feat/RTD-058-legal-pages-and-trust`
- Scope: halaman `/syarat-ketentuan`, `/kebijakan-privasi`, `/kebijakan-refund` (Markdown di `resources/markdown/`), `/kontak` (data dari `config/site.php`), bagian "Beli aplikasi dengan tenang" di beranda, footer berkolom, catatan persetujuan di bawah tombol beli, sitemap.
- Non-goals: formulir kontak, checkbox persetujuan wajib di checkout, fitur hapus akun mandiri, gambar produk dan hero visual (berikutnya).

Acceptance criteria:
- [x] Tiga dokumen hukum dan halaman kontak bisa diakses publik, terindeks, ada canonical, masuk sitemap
- [x] Kontak hanya menampilkan kanal yang diisi; tanpa kontak tampil pesan "sedang disiapkan"
- [x] Isi dokumen sesuai perilaku sistem: data yang disimpan, cookie, Xendit, backup 14 hari, refund manual + lisensi dicabut, batas 7 hari
- [ ] Review isi dokumen oleh pemilik produk (draf, bukan nasihat hukum) dan pengisian `SITE_*` di server

Verifikasi:
- `php artisan test`: 164 test lulus (6 baru di `tests/Feature/LegalPagesTest.php`); Pint lulus; `npm run build` sukses.
- Browser lokal: beranda 1280px, `/kontak` dengan email + WhatsApp contoh, `/kebijakan-refund` di 390px; console tanpa error.

## RTD-059: Logo RakitIde dan warna brand dari logo

- Owner/agent: Claude Code (2026-12-12)
- Branch: `feat/RTD-059-brand-logo`
- Scope: logo dari pemilik produk digambar ulang sebagai SVG (`public/logo.svg`, `Components/AppLogo.vue`) dan dipasang di header, footer, halaman auth, sidebar admin; favicon (SVG, ICO 16/32/48, apple-touch-icon 180), `og:image` default, `theme-color`; token `brand-*` diganti dari indigo ke oranye/navy logo dengan kontras AA.
- Non-goals: gambar produk dan hero visual, web font, mode gelap.

Verifikasi:
- `php artisan test`: 164 lulus; `npm run build` sukses.
- SVG dirender berdampingan dengan PNG asli: bentuk dan warna sama.
- Browser lokal: beranda, `/produk`, `/login`, dashboard admin (editor demo); tombol `#CC4310` dengan teks putih 4,8:1, link `#B93D0C` 5,6:1.

## RTD-060: Ikon dan galeri screenshot produk, pemolesan tampilan publik

- Owner/agent: Claude Code (2026-12-12)
- Branch: `feat/RTD-060-product-media`
- Scope: kolom `products.icon_image` + `products.gallery` (JSON, maks 8, alt per gambar), aturan validasi `UploadedImagePath` (dipakai juga sampul artikel), field ikon + `GalleryField` (unggah banyak, geser urutan, alt, hapus) di form admin produk; kartu produk bersampul, halaman produk dengan galeri + lightbox dan kartu harga baru, `og:image` dan JSON-LD `screenshot`; hero beranda dua kolom dari data asli, sampul cadangan kartu artikel.
- Non-goals: hapus otomatis file yang tidak lagi dipakai, crop di browser, video.

Verifikasi:
- `php artisan test`: 174 lulus (10 baru di `tests/Feature/ProductMediaTest.php`); Pint lulus; `npm run build` sukses.
- Browser lokal (data contoh, dihapus setelahnya): admin menggeser urutan, mengunggah screenshot baru, mengisi alt, menyimpan; urutan tersimpan benar. Halaman produk 1280px dan 390px, lightbox (klik, panah, Esc, fokus kembali), beranda 1280px dan 390px tanpa overflow horizontal.

## RTD-061: Thumbnail gambar dan pembersihan upload yang tidak dipakai

- Owner/agent: Claude Code (2026-12-12)
- Branch: `feat/RTD-061-image-thumbnails`
- Scope: `ImageUploader` membuat thumbnail WebP 800 px di setiap upload; kartu artikel/produk, ikon, strip galeri, dan pratinjau admin memakai thumbnail; galeri utama memakai `srcset`; command `images:thumbnails` (backfill) dan `images:prune` (terjadwal 03.00 WIB, masa tenggang 2 hari, `--dry-run`).
- Non-goals: CDN, format AVIF, beberapa ukuran thumbnail, cache header khusus.

Verifikasi:
- `php artisan test`: 177 lulus (3 baru di `tests/Feature/ImageMaintenanceTest.php`); Pint lulus; `npm run build` sukses.

## RTD-047: Server lisensi aplikasi (edisi, aktivasi domain, token)

- Owner/agent: Claude Code (2026-12-12), ADR 0006 (Accepted)
- Branch: `feat/RTD-047-license-server`
- Scope: `app_code` + edisi `lite`/`pro` di produk dan lisensi; `POST /api/license/activate` dan `GET /api/license/public-key`; token JWT RS256 30 hari tanpa dependency baru; 1 domain per lisensi (normalisasi `www`, domain uji coba gratis); rate limit per IP dan per kunci; daftar domain dan tombol lepas domain di `/akun` (sekali per 30 hari) dan `/admin/licenses` (tanpa batas, audit log); command `license:generate-key`; cek private key di `app:preflight`.
- Non-goals: upgrade Lite ke Pro (RTD-063), unduhan rilis (RTD-064), klien Web School 3.0.0 (RTD-065), web demo dan EULA (RTD-066).

Verifikasi:
- `php artisan test`: 195 lulus (11 di `LicenseActivationApiTest`, 4 di `LicenseActivationManagementTest`, tambahan di `LicenseTest`, `ProductManagementTest`, `PreflightTest`); Pint lulus; `npm run build` sukses.
- Token diverifikasi dengan `firebase/php-jwt` dari vendor Web School (klaim `aud` dan `edition` terbaca).
- Browser lokal 390 px (data contoh, dihapus setelahnya): kartu lisensi menampilkan domain aktif, lepas domain dengan konfirmasi, pesan sukses tampil.

## RTD-067: Deploy tanpa akses GitHub dari server

- Owner/agent: Claude Code (2026-12-12)
- Branch: `fix/RTD-067-deploy-tanpa-github`
- Masalah: deploy RTD-047 gagal karena server staging tidak bisa membuka koneksi HTTPS keluar ke GitHub (juga Google; API Xendit tetap terjangkau). Situs sempat 503 karena maintenance mode sudah menyala, lalu dipulihkan dengan `artisan up`.
- Perbaikan: `scripts/deploy-staging.sh` mengirim `main` sebagai git bundle lewat SSH sebelum maintenance mode, lalu server `git fetch` dari bundle itu. Composer tidak butuh internet selama `composer.lock` tidak berubah; perubahan dependency PHP butuh akses Packagist (ditangani saat terjadi).

## RTD-065: Web School 3.0.0 memakai server lisensi RakitIde

- Owner/agent: Claude Code (2026-12-12), ADR 0006
- Repo: `web-school` (lokal `../web-school`), PR khoirul-mustofa/web-school#1 ke branch `dev`
- Scope: Lite dan Pro wajib kunci lisensi (kunci `LITE` dan opsi Lite tanpa kunci di installer dihapus); edisi dari klaim `edition` token; klaim `aud` dan `app` dicek; public key RakitIde ikut git; token sah terakhir disimpan di `storage/app/license_state.json`; masa tenggang 14 hari lalu panel admin terkunci ke `Admin/LicenseRequired` (website publik tetap tampil); URL lama diganti `rakitide.my.id`; versi 3.0.0, CHANGELOG, panduan instalasi.
- Non-goals: mode demo (RTD-066), paket rilis/unduhan ber-watermark (RTD-064), enkripsi kode.

Verifikasi:
- `vendor/bin/phpunit tests/Feature/LicenseServiceTest.php`: 11 lulus (test pertama di repo itu; menemukan bug selisih hari bertanda di Carbon 3 yang membuat masa tenggang tidak pernah habis).
- `npm run build` sukses.
- End-to-end ke server RakitIde lokal (data uji dihapus setelahnya): aktivasi Web School Lite berhasil, status `lite`, domain kedua ditolak karena kuota 1 domain.

## RTD-069: Perpanjangan masa update tahunan

- Owner/agent: Claude Code (2026-12-12), disetujui pemilik produk ("kerjakan", 2026-12-12)
- Branch: `feat/RTD-069-perpanjangan-update`
- Scope: `products.renewal_price` (form admin), `licenses.renewal_reminded_for`; order `type=renewal`; `LicenseRenewer` (penawaran 60 hari sebelum berakhir, terapkan +1 tahun saat lunas, kembalikan saat refund); `POST /akun/lisensi/{license}/perpanjang`; kotak perpanjangan di kartu lisensi; email lunas dan refund khusus perpanjangan; `licenses:remind-renewal` terjadwal harian (pengingat 14 hari sebelum berakhir, sekali per masa update); Syarat & Ketentuan dan Kebijakan Refund menyebut perpanjangan dan upgrade.
- Non-goals: perpanjangan otomatis (auto-debit), diskon perpanjangan dini.

Verifikasi:
- `php artisan test`: 222 lulus (7 baru di `tests/Feature/LicenseRenewalTest.php`); Pint lulus; `npm run build` sukses.
- Browser lokal 390 px (data uji dihapus setelahnya): kotak perpanjangan di kartu lisensi `/akun`.

## RTD-063: Upgrade lisensi Lite ke Pro

- Owner/agent: Claude Code (2026-12-12), ADR 0006 bagian 2, harga disetujui pemilik produk (Lite Rp299.000, Pro Rp749.000, selisih Rp450.000)
- Branch: `feat/RTD-063-upgrade-lite-pro`
- Scope: kolom `orders.type`, `target_license_id`, `license_changes`; `LicenseUpgrader` (penawaran harga selisih, terapkan saat lunas, kembalikan saat refund); `OrderPaymentService::checkoutUpgrade()`; route `POST /akun/lisensi/{license}/upgrade`; kotak upgrade di kartu lisensi; email lunas dan refund khusus upgrade; detail pesanan admin menampilkan jenis order dan peringatan upgrade yang tidak diterapkan; flash error di layout akun.
- Non-goals: upgrade otomatis di aplikasi Web School (pembeli mengaktifkan ulang kunci), upgrade dengan nominal 0.

Verifikasi:
- `php artisan test`: 215 lulus (8 baru di `tests/Feature/LicenseUpgradeTest.php`); Pint lulus; `npm run build` sukses.
- Browser lokal 390 px (data uji dihapus setelahnya): kotak upgrade di kartu lisensi `/akun` dengan harga selisih Rp450.000.

## RTD-068: Harga promo (harga coret)

- Owner/agent: Claude Code (2026-12-12), disetujui pemilik produk ("kerjakan", 2026-12-12)
- Branch: `feat/RTD-068-harga-promo`
- Scope: kolom `products.sale_price` dan `sale_ends_at`; form admin (harga promo + akhir promo, zona waktu tampilan); harga normal dicoret di kartu produk, beranda, dan halaman produk, dengan label Promo dan tanggal berakhir; checkout dan JSON-LD `offers` memakai harga yang berlaku; promo berakhir otomatis; label Promo di daftar produk admin.
- Non-goals: kuota promo (mis. 20 pembeli pertama), kode kupon.

Verifikasi:
- `php artisan test`: 207 lulus (5 baru: checkout harga promo dan setelah promo berakhir, validasi dan zona waktu form admin, menghapus promo, halaman produk); Pint lulus; `npm run build` sukses.
- Browser lokal (produk uji dihapus setelahnya): halaman produk 1280 px dan daftar produk 390 px menampilkan harga coret, label Promo, dan tanggal berakhir.

## RTD-064: Rilis produk dan unduhan ber-watermark

- Owner/agent: Claude Code (2026-12-12), ADR 0006 bagian 6
- Branch: `feat/RTD-064-product-downloads`
- Scope: tabel `product_releases` dan `license_downloads`; halaman admin rilis per produk (unggah ZIP 200 MB, hapus, jumlah unduhan, jumlah file ber-watermark); `php artisan releases:add` untuk file besar; unduhan dari `/akun` hanya untuk lisensi aktif dan rilis dalam masa update; penanda `__RAKITIDE_LICENSE__` diganti `RKI-<public_id>` pada salinan sementara; log unduhan; audit log unggah/hapus rilis.
- Non-goals: penanda watermark di kode Web School dan skrip build paket (menyusul di repo `web-school`), backup otomatis ZIP rilis, CDN.

Verifikasi:
- `php artisan test`: 202 lulus (7 baru di `tests/Feature/ProductReleaseTest.php`); Pint lulus; `npm run build` sukses.
- Browser lokal (data contoh, dihapus setelahnya): halaman admin rilis 1280 px; kartu lisensi `/akun` 390 px dengan daftar unduhan dan catatan rilis; unduhan ZIP 200 dengan nama `web-school-pro-3.0.0.zip`.

