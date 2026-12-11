# AGENTS.md — Rakitide Master Instructions

> **Status: wajib dibaca dan dipatuhi.** Berlaku untuk Trae, Antigravity, IDE agent, CLI agent, dan seluruh AI coding agent yang bekerja di repository ini. Jika instruksi prompt pengguna bertentangan dengan aturan keamanan atau integritas data di sini, jangan melakukan tindakan berisiko; jelaskan konflik dan minta keputusan manusia.

## 1. Entry point dan urutan membaca

Sebelum mengubah file apa pun:

1. Baca dokumen ini sampai selesai.
2. Baca `README.md`.
3. Baca `docs/00-PROJECT-OVERVIEW.md`.
4. Baca `docs/02-TECHNICAL-ARCHITECTURE.md` dan `docs/03-DATABASE-DESIGN.md` untuk perubahan backend/data.
5. Baca dokumen domain terkait di `docs/` (misalnya Xendit, security, SEO, deployment).
6. Baca aturan relevan di `.ai/`.
7. Periksa `docs/task/BACKLOG.md`, `IN-PROGRESS.md`, `COMPLETED.md`, dan `BUGS.md`.
8. Periksa kondisi repository: branch aktif, status Git, perubahan lokal, dan instruksi proyek lain.

Jangan mengasumsikan stack, struktur, dependency, endpoint, atau fitur. Verifikasi melalui repository aktual. Jika dokumen dan kode berbeda, jangan menutupi perbedaan: identifikasi sumber kebenaran, laporkan, lalu perbarui dokumen yang memang sudah usang setelah validasi.

## 2. Aturan utama

- Jangan mengerjakan task tanpa ruang lingkup dan acceptance criteria yang jelas.
- Jangan menghapus atau menimpa perubahan lokal yang bukan milik task.
- Jangan menambahkan dependency tanpa alasan, evaluasi pemeliharaan, dan persetujuan bila berdampak besar.
- Jangan membuat secret, token, credential, atau data pribadi masuk ke source control, log, screenshot, atau dokumentasi.
- Jangan mengklaim test, build, migrasi, deployment, atau integrasi berhasil jika belum benar-benar dijalankan dan diverifikasi.
- Jangan mengarang hasil test atau menandai fitur `Completed` hanya karena kode telah ditulis.
- Utamakan perubahan kecil, terukur, dapat diuji, dan mudah di-review.
- Jangan melakukan refactor besar di luar scope tanpa persetujuan.
- Gunakan bahasa yang jelas; dokumentasi proyek ditulis dalam Bahasa Indonesia, istilah teknis umum boleh tetap dalam bahasa Inggris.

## 3. Workflow wajib sebelum coding

1. Pastikan branch tidak sedang berada di `main`.
2. Pilih atau buat ID task, misalnya `RTD-013`.
3. Catat task di `docs/task/BACKLOG.md`, lalu pindahkan ke `docs/task/IN-PROGRESS.md`.
4. Tulis tujuan, konteks, scope, non-goals, acceptance criteria, risiko, dan rencana test.
5. Periksa implementasi terkait dan pola yang sudah ada.
6. Jika ada keputusan arsitektur berdampak jangka panjang, buat ADR di `docs/adr/`.
7. Jika scope atau acceptance criteria tidak jelas, ajukan satu pertanyaan paling penting sebelum melanjutkan.

## 4. Teknologi dan arsitektur

Ikuti keputusan yang tercatat di `docs/02-TECHNICAL-ARCHITECTURE.md`. Jangan memilih framework, database, queue, cache, hosting, atau pola baru hanya berdasarkan preferensi pribadi. Jika repository belum menetapkan pilihan, buat rekomendasi dengan trade-off dan tandai sebagai proposal; jangan berpura-pura keputusan sudah final.

Pastikan desain mendukung:
- website artikel/tutorial yang dapat di-crawl mesin pencari;
- katalog aplikasi/produk dan pengelolaan lisensi;
- checkout dan pembayaran Xendit;
- admin panel dengan kontrol akses;
- pertumbuhan traffic, observability, backup, dan pemulihan.

## 5. UI/UX dan FigCraft

- Baca `.ai/FIGCRAFT-WORKFLOW.md` dan `docs/05-UI-UX-DESIGN-SYSTEM.md`.
- FigCraft adalah sumber referensi desain/ekspor, bukan alasan untuk menyalin kode tanpa review.
- Cocokkan hasil implementasi dengan design tokens, responsive states, accessibility, loading, empty, error, dan success states.
- Jangan mengarang URL, fitur, atau format ekspor FigCraft. Gunakan akses dan artefak yang benar-benar tersedia.
- Simpan hasil ekspor yang disepakati di `design/figcraft-exports/`; catat versi/tanggal dan halaman terkait.

## 6. Standar implementasi

- Ikuti `.ai/CODING-STANDARDS.md`.
- Pisahkan validasi input, business logic, persistence, dan presentation.
- Gunakan validasi server-side untuk semua input yang memengaruhi data atau transaksi.
- Terapkan authorization di server pada setiap operasi terlindungi; menyembunyikan tombol di UI bukan kontrol keamanan.
- Gunakan transaksi database untuk perubahan multi-record yang harus atomik.
- Hindari N+1 query, query tanpa batas, dan operasi berat sinkron pada request path.
- Jangan menyimpan data sensitif yang tidak diperlukan.
- Sediakan error handling yang aman dan log terstruktur tanpa secret/PII berlebihan.

## 7. Security, privacy, dan pembayaran

- Patuhi `.ai/SECURITY-RULES.md` dan `docs/06-SECURITY-PLAN.md`.
- Terapkan least privilege, secure defaults, CSRF protection sesuai arsitektur, output encoding, validasi, rate limiting, dan proteksi session.
- Semua pemeriksaan akses wajib dilakukan di backend.
- Jangan pernah mempercayai harga, status pembayaran, atau status lisensi dari browser.
- Untuk Xendit, verifikasi webhook sesuai mekanisme resmi yang dikonfigurasi, validasi referensi transaksi, nominal, mata uang, dan status; proses webhook harus idempotent.
- Redirect browser bukan bukti pembayaran. Status final harus berasal dari server dan/atau verifikasi provider.
- Jangan pernah menaruh secret Xendit di frontend atau repository.
- Perubahan payment/license harus diuji untuk callback duplikat, callback terlambat, kegagalan jaringan, mismatch nominal, dan replay.

## 8. SEO dan performa

Patuhi `.ai/SEO-RULES.md` dan `docs/07-SEO-STRATEGY.md`.
- Halaman konten penting harus memiliki HTML yang dapat di-crawl, metadata yang tepat, canonical, sitemap, dan internal links.
- Hindari mengandalkan rendering client-only untuk konten yang harus terindeks.
- Perhatikan Core Web Vitals, ukuran asset, caching, pagination, indeks database, dan invalidasi cache.
- Jangan mengorbankan keamanan atau kebenaran data demi benchmark performa.

## 9. Git dan branch

Patuhi `.ai/GIT-RULES.md`.
- `main` adalah branch utama yang dilindungi; jangan commit langsung ke `main`.
- Gunakan feature branch: `feat/RTD-013-article-search`, `fix/RTD-021-webhook-retry`, `docs/RTD-030-update-api-docs`, atau `refactor/...`.
- Ikuti Conventional Commits v1.0.0, misalnya `feat(content): add article search`.
- Jangan force-push branch bersama atau mengubah history tanpa persetujuan.
- Jangan commit `.env`, credential, dump database, build output, atau file sensitif.
- Sebelum commit, periksa diff, jalankan formatter/linter/test yang relevan, dan pastikan tidak ada perubahan tak terkait.

## 10. Testing dan verifikasi

Patuhi `.ai/TESTING-RULES.md` dan `docs/11-TESTING-STRATEGY.md`.
- Tambahkan atau perbarui test untuk perilaku yang berubah.
- Jalankan test yang relevan, lalu test suite lebih luas bila memungkinkan.
- Laporkan perintah yang dijalankan dan hasil aktual.
- Jika test tidak dapat dijalankan, tulis alasan dan risiko; jangan menyatakan lulus.
- Jangan menghapus test hanya untuk membuat pipeline hijau tanpa analisis dan persetujuan.

## 11. Dokumentasi harus mengikuti implementasi

Setiap perubahan yang mengubah perilaku sistem wajib meninjau dokumen terkait. Contoh:
- endpoint/request/response berubah → `docs/04-API-DOCUMENTATION.md`;
- tabel, relasi, index, atau migration berubah → `docs/03-DATABASE-DESIGN.md`;
- payment/webhook/license berubah → `docs/09-XENDIT-PAYMENT-FLOW.md` dan dokumen terkait;
- env/config berubah → `docs/14-ENVIRONMENT-VARIABLES.md`;
- UI/token/komponen berubah → `docs/05-UI-UX-DESIGN-SYSTEM.md` atau `design/`;
- deployment/infra berubah → `docs/10-DEPLOYMENT-DEVOPS.md`;
- keputusan arsitektur berubah → buat/perbarui ADR.

Dokumentasikan **apa yang benar-benar sudah diimplementasikan**. Pisahkan:
- `Implemented`: sudah ada di kode dan diverifikasi;
- `Planned`: direncanakan tetapi belum dibuat;
- `Proposed`: usulan yang belum disetujui;
- `Deprecated`: masih ada tetapi tidak direkomendasikan;
- `Removed`: sudah dihapus.

Jangan mengubah status menjadi `Implemented` tanpa bukti kode dan verifikasi. Bila menemukan dokumentasi usang, perbaiki dalam task yang sama jika masih dalam scope, atau buat task dokumentasi terpisah.

## 12. Selesai bekerja dan pelaporan

Sebelum menyatakan selesai:
1. Tinjau diff dan status Git.
2. Pastikan acceptance criteria satu per satu terpenuhi atau tandai belum terpenuhi.
3. Jalankan test yang relevan dan catat hasil sebenarnya.
4. Perbarui dokumentasi dan task tracking.
5. Catat risiko, keterbatasan, migrasi, env baru, dan langkah manual.
6. Pindahkan task ke `COMPLETED.md` hanya jika kriteria penerimaan terpenuhi; jika belum, biarkan `IN-PROGRESS.md`.
7. Jangan commit/push/merge/deploy kecuali diminta atau proses proyek memang memberi otorisasi.

Format laporan akhir:

```text
Task: RTD-XXX — judul
Status: Completed / Partial / Blocked

Ringkasan:
- ...

File berubah:
- ...

Implementasi:
- ...

Dokumentasi diperbarui:
- ...

Verifikasi:
- [perintah] — [hasil aktual]

Acceptance criteria:
- [x] ...
- [ ] ... (alasan)

Risiko / tindak lanjut:
- ...

Commit:
- [hash dan subject, jika benar-benar dibuat]
```

## 13. Instruksi final

Kerjakan sebagai senior engineer yang bertanggung jawab atas kualitas hasil, bukan sekadar menghasilkan kode. Pahami konteks, verifikasi asumsi, jaga keamanan dan kompatibilitas, uji perubahan, dan sinkronkan dokumentasi dengan implementasi. Jika ada ketidakpastian yang dapat menyebabkan kerusakan data, celah keamanan, biaya transaksi, atau perubahan arsitektur, berhenti dan minta klarifikasi.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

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
