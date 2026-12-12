# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Konteks Proyek
- **Nama:** RakitIde, platform artikel/tutorial, katalog & penjualan aplikasi/lisensi digital, pembayaran via **Xendit**.
- **Bekerja bersama:** junior developer dan agent lain (Trae, Antigravity, OpenCode). Dokumentasi ditulis dalam Bahasa Indonesia; istilah teknis boleh bahasa Inggris.
- **Keadaan repo saat ini:** halaman publik (home, artikel, kategori, produk, sitemap, robots, 404) sudah ada: halaman Vue di `resources/js/Pages/` (layout `resources/js/Layouts/`, komponen `resources/js/Components/`), controller Inertia di `app/Http/Controllers/Public/`, model `Article`/`Category`/`Product`. Auth staf (Laravel Fortify, ADR 0002) dan panel admin `/admin` (CRUD artikel, kategori, produk) sudah ada: controller di `app/Http/Controllers/Admin/`, halaman di `resources/js/Pages/Admin/` dan `Pages/Auth/`, otorisasi lewat Policy + gate `access-admin`, role di `users.role` (`App\Enums\UserRole`: `admin`, `editor`). 2FA TOTP Fortify wajib untuk admin (middleware `admin.2fa`, halaman `/admin/akun/keamanan`; `AUTH_REQUIRE_ADMIN_2FA=false` hanya berlaku di non-production). Audit log (`App\Models\AuditLog::record()`, tabel `audit_logs`, halaman `/admin/audit-log` khusus admin) mencatat perubahan konten, role, password, dan 2FA; tindakan admin baru yang mengubah data wajib ikut dicatat. Akun pelanggan (RTD-042, ADR 0004): registrasi + verifikasi email Fortify, user tanpa role, halaman `/akun` (`app/Http/Controllers/Account/`, `Pages/Account/`); login mengarahkan staf ke `/admin` dan pelanggan ke `/akun` (`User::homeUrl()`). Order + checkout Xendit (RTD-043, ADR 0005): Payment Sessions hosted, `App\Services\Payments\OrderPaymentService` satu-satunya pengubah status order, webhook `/webhooks/xendit` diverifikasi token lalu status diambil ulang dari API Xendit. Lisensi (RTD-044): `App\Services\Licenses\LicenseIssuer` menerbitkan satu lisensi per order dalam transaksi yang sama saat order lunas (update 1 tahun, batas aktivasi disalin dari `products.activation_limit`); tampil di `/akun` dan `/admin/licenses`. Pembeli menerima email konfirmasi berisi kunci lisensi lewat queue (`App\Notifications\OrderPaidNotification`, RTD-055). Order `pending` yang webhooknya hilang disinkronkan oleh `orders:reconcile` terjadwal tiap 10 menit (RTD-046). Refund manual (RTD-045): admin mencatat refund di `/admin/orders/{reference}` lewat `OrderPaymentService::refund()` (order `refunded`, lisensi dicabut, audit log, email ke pembeli). Dokumen hukum (Syarat & Ketentuan, Kebijakan Privasi, Kebijakan Refund) berupa Markdown di `resources/markdown/` lewat `Public\PageController` (perbarui `updated` di `LEGAL_PAGES` saat isinya berubah; klaim di bagian "Beli aplikasi dengan tenang" di `Home.vue` harus sesuai dokumen itu); kontak publik dari `config/site.php` (`SITE_*`) di `/kontak` (RTD-058). Produk punya ikon (`icon_image`) dan galeri screenshot (`gallery` JSON, maks 8, RTD-060), serta harga promo opsional (`sale_price` + `sale_ends_at`, RTD-068): nominal yang ditagih selalu `Product::currentPrice()`, jangan `price` langsung; path gambar dari form selalu divalidasi `App\Rules\UploadedImagePath`. Upload membuat thumbnail `<uuid>.thumb.webp` 800 px (`ImageUploader::thumbnailUrl()` untuk tampilan kecil); `images:prune` terjadwal menghapus upload yang tidak dirujuk, jadi tempat baru yang menyimpan path gambar wajib ikut didaftarkan di `PruneUnusedImages::usedPaths()` (RTD-061). Server lisensi aplikasi (RTD-047, ADR 0006): produk punya `app_code` + edisi `lite`/`pro`; `POST /api/license/activate` (`routes/api.php`) lewat `App\Services\Licenses\LicenseActivationService` menerbitkan JWT RS256 30 hari (ditandatangani `LicenseTokenSigner` dengan `openssl_sign`, private key dari `php artisan license:generate-key`, di luar git), 1 domain per lisensi dicatat di `license_activations`, domain bisa dilepas pembeli (sekali per 30 hari) atau admin. Klien pertama: Web School (repo `web-school`, lokal `../web-school`). Web School 3.0.0 sudah memakai server ini (RTD-065); paket rilisnya meng-obfuscate file penjaga lisensi dengan YAK Pro - Po saat build (RTD-070, ADR 0007, versi 3.0.1). Rilis produk (RTD-064): admin mengunggah ZIP per produk (`/admin/products/{id}/releases` atau `php artisan releases:add`), disimpan di disk `local`; pemegang lisensi aktif mengunduh dari `/akun` rilis yang masuk masa update, dengan penanda `__RAKITIDE_LICENSE__` diganti sidik jari lisensi (`App\Services\Releases\ProductReleaseService`). Upgrade Lite ke Pro (RTD-063): order `type=upgrade` dengan `target_license_id`, harga selisih dari `App\Services\Licenses\LicenseUpgrader`, lisensi yang sama diubah ke Pro saat lunas dan dikembalikan ke Lite saat refund. Perpanjangan update 1 tahun (RTD-069): order `type=renewal`, harga `products.renewal_price`, `App\Services\Licenses\LicenseRenewer`, pengingat email `licenses:remind-renewal` terjadwal. Server MCP konten (RTD-072, ADR 0008): AI (Claude, Gemini, Cursor) membuat/mengubah **draf** artikel lewat `POST /mcp/konten` (`routes/ai.php`, `App\Mcp\Servers\ContentServer`) dengan token Sanctum `content:draft` yang dibuat staf di `/admin/akun/token-ai`; semua tulisan lewat `App\Services\Content\McpArticleDrafts` dan wajib lolos `App\Support\ContentStandard` (aturan [cek otomatis] di `docs/15-CONTENT-STANDARD.md`, yang juga dikirim ke AI sebagai instruksi server); `articles.source`/`source_client` hanya untuk admin, jangan pernah tampil di halaman publik. Web demo masih `Planned` (RTD-066). Keputusan stack di `docs/adr/0001-stack-dan-rendering-halaman-publik.md` (status `Accepted`, RTD-002).
- **Stack terpasang:** PHP ^8.2, Laravel 12, PHPUnit 11, Laravel Pint, Vite 6, Tailwind CSS v4 (via `@tailwindcss/vite`, tanpa `tailwind.config.js`), **Vue.js 3 rilis terbaru** (`vue@3.5.47`), Inertia.js v3 (`inertiajs/inertia-laravel` ^3 + `@inertiajs/vue3` ^3) dengan SSR (`resources/js/ssr.js`), Tiptap v3 (MIT) untuk editor visual admin (ADR 0003). Konfigurasi di `config/inertia.php`: path halaman diset ke `resources/js/Pages` (default v3 adalah `js/pages` huruf kecil; jangan dikembalikan).
- **Frontend:** **semua halaman dan frontend memakai Vue** (Composition API, `<script setup>`) lewat `Inertia::render()`; jangan membuat halaman Blade baru. Blade hanya untuk root template `resources/views/app.blade.php` (metadata SEO dari prop `seo`, lihat `App\Support\Seo`) dan respons non-HTML seperti `sitemap.xml`. `v-html` hanya untuk HTML Markdown yang sudah di-escape server.
- **Database:** lokal memakai MySQL (`.env`, database `webku`); `.env.example` default `sqlite`. Test memakai SQLite in-memory (diset di `phpunit.xml`). Session, cache, dan queue memakai driver `database`.
- **Konten:** body artikel dan deskripsi produk disimpan sebagai Markdown dan dirender dengan `Str::markdown` (`html_input => escape`); jangan render HTML mentah dari database. Render Markdown selalu lewat `App\Support\Markdown::toHtml()` (GFM). Admin menulis lewat `Components/Admin/MarkdownEditor.vue` (editor visual yang menyimpan Markdown). Harga disimpan integer (rupiah). `Model::preventLazyLoading()` aktif di luar production.
- **Data contoh lokal:** `php artisan db:seed` (local/testing) menjalankan `DemoStaffSeeder` + `DemoContentSeeder`. Akun demo: `admin@rakitide.test` / `editor@rakitide.test`, password `password`, hanya lokal; seeder menolak jalan di environment lain. Admin demo belum punya 2FA: atur lewat aplikasi autentikator, atau set `AUTH_REQUIRE_ADMIN_2FA=false` di `.env` lokal.
- **Akun staf di server:** `php artisan app:create-staff --email=... --role=admin|editor` (password ditanyakan interaktif). Registrasi publik tidak aktif.
- **Tanggal:** disimpan UTC; input/tampilan admin memakai `config('app.display_timezone')` (default `Asia/Jakarta`).
- **Bahasa:** pesan validasi/auth Bahasa Indonesia di `lang/id/` dan `lang/id.json`; tambahkan terjemahan saat memakai aturan validasi baru.

## Perintah
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate && php artisan migrate

composer run dev            # server + queue:listen + pail (log) + vite sekaligus
npm run dev                 # vite saja
npm run build               # build aset produksi (client + SSR ke bootstrap/ssr/)
php artisan inertia:start-ssr  # jalankan server SSR (wajib di staging/production)

php artisan test                                  # seluruh test
php artisan test --testsuite=Feature              # satu suite (Unit / Feature)
php artisan test --filter=NamaTest                # satu kelas/method test
php artisan test tests/Feature/PublicPagesTest.php  # satu file

vendor/bin/pint             # format kode PHP
vendor/bin/pint --test      # cek format tanpa mengubah
```
Catatan:
- PHP lokal berasal dari Laravel Herd (`~/.config/herd/bin/php.bat`); jalankan perintah `php`/`composer`/`vendor/bin/*` lewat PowerShell, karena di Git Bash `php` tidak ditemukan.
- Feature test yang merender layout perlu `$this->withoutVite()` (atau jalankan `npm run build` dulu); periksa halaman dengan `assertInertia(fn ($page) => $page->component('Articles/Show')->has(...))`.

Staging: `https://rakitide.my.id` (cPanel, SSR lewat Unix socket dijaga `scripts/ssr-supervise.sh`, panel admin tanpa SSR, tidak diindeks); deploy dengan `scripts/deploy-staging.sh`, detail di `docs/10-DEPLOYMENT-DEVOPS.md`. Server ini akan dinaikkan menjadi production (domain tetap); checklist go-live dan `php artisan app:preflight` di docs/10 (RTD-062).

## Dokumen Rujukan
Baca yang relevan sebelum mengubah kode (nama file persis):
- `docs/00-PROJECT-OVERVIEW.md` … `docs/15-CONTENT-STANDARD.md`: overview, PRD, arsitektur (`02`), database (`03`), API (`04`), UI/UX (`05`), security (`06`), SEO (`07`), performa (`08`), alur Xendit (`09`), deployment (`10`), testing (`11`), roadmap (`12`), Definition of Done (`13`), env (`14`), standar konten artikel untuk staf dan AI (`15`).
- `docs/adr/`: Architecture Decision Records (`0001-short-title.md`, status Proposed/Accepted/Superseded/Rejected).
- `docs/task/`: `BACKLOG.md`, `IN-PROGRESS.md`, `COMPLETED.md`, `BUGS.md` (alur di `docs/task/README.md`).
- `.ai/`: `RULES.md`, `WORKFLOW.md`, `CODING-STANDARDS.md`, `SECURITY-RULES.md`, `SEO-RULES.md`, `TESTING-RULES.md`, `GIT-RULES.md`, `DESIGN-RULES.md`, `FIGCRAFT-WORKFLOW.md`, serta checklist di `.ai/skills/`.
- `design/design-system.md` (token & komponen) dan `design/figcraft-exports/` (ekspor FigCraft; catat metadata ekspor di `design/README.md`). MCP `figcraft-app` dikonfigurasi di `opencode.json`.

## Alur Kerja Task
1. Jangan bekerja di `main`. Buat branch dari `main` bertaut ID task: `feat/RTD-xxx-slug`, `fix/…`, `docs/…`, `refactor/…`, `chore/…`.
2. Ambil/buat ID task unik `RTD-xxx` (jangan daur ulang ID). Catat di `BACKLOG.md`, pindahkan ke `IN-PROGRESS.md` beserta branch, scope, non-goals, dan acceptance criteria. Bug dicatat di `BUGS.md`.
3. Keputusan berdampak jangka panjang (stack, auth, queue, cache, hosting, dependency besar) → buat ADR berstatus `Proposed`; jangan diperlakukan final sebelum disetujui.
4. Implementasi kecil dan terukur; jalankan Pint dan test yang relevan. Laporkan perintah dan hasil aktual; jangan klaim lulus bila tidak dijalankan.
5. Pindahkan ke `COMPLETED.md` hanya jika Definition of Done (`docs/13`) terpenuhi.
6. Commit dengan Conventional Commits v1.0.0, idealnya ber-scope: `feat(content): add article search`. Jangan commit/push/merge kecuali diminta.

## Sinkronisasi Dokumentasi
Dokumen menjelaskan yang **benar-benar sudah ada**; tandai lainnya `Planned` / `Proposed` / `Deprecated` / `Removed`. Saat perilaku berubah, perbarui:
- endpoint → `docs/04-API-DOCUMENTATION.md`
- tabel/relasi/index/migration → `docs/03-DATABASE-DESIGN.md`
- payment/webhook/license → `docs/09-XENDIT-PAYMENT-FLOW.md`
- env/config → `docs/14-ENVIRONMENT-VARIABLES.md` (dan `.env.example`, tanpa nilai rahasia)
- UI/token/komponen → `docs/05-UI-UX-DESIGN-SYSTEM.md` atau `design/`
- deployment/infra → `docs/10-DEPLOYMENT-DEVOPS.md`

## Arsitektur Target (dari `docs/02` & `docs/09`)
- Domain dipisah: content, identity, catalog, order, payment, license, administration. Controller tipis; validasi (Form Request), business logic (service/domain), dan persistence terpisah.
- Backend adalah sumber kebenaran untuk harga, order, status pembayaran, dan lisensi, tidak pernah dari browser.
- **Xendit:** backend menghitung nominal dari database dan membuat order ber-reference unik → payment request dibuat server-side → webhook masuk ke endpoint khusus, diverifikasi sesuai mekanisme resmi, dicocokkan reference/amount/currency/status, diproses **idempotent** dalam transaksi DB → order `paid` dan lisensi terbit hanya setelah verifikasi. Redirect sukses bukan bukti bayar. Wajib diuji: webhook invalid, duplikat, retry, out-of-order/terlambat, mismatch nominal/mata uang, replay.
- **SEO:** konten artikel/produk harus berupa HTML yang dapat di-crawl (jangan client-only rendering), dengan title, meta description, canonical, Open Graph, structured data yang sesuai, sitemap; checkout/admin/private di-noindex. Perubahan URL wajib mempertimbangkan redirect.
- **Performa:** cegah N+1, pagination dan batas ukuran list, pekerjaan berat ke queue, caching berbasis metrik dengan invalidasi jelas.
- **UI:** ikuti token di `design/design-system.md`; mobile-first; sediakan state loading/empty/error/success/disabled/focus; aksesibel. Ekspor FigCraft adalah referensi, jangan disalin tanpa review.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package; do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain; don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/Pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v2

- Use all Inertia features from v1 and v2. Check the documentation before making changes to ensure the correct approach.
- New features: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
