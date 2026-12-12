<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Product;
use App\Models\User;
use App\Services\Licenses\LicenseTokenSigner;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Checklist go-live yang dibaca dari kondisi nyata server (RTD-062).
 * GAGAL menghalangi go-live (exit code 1); PERINGATAN perlu dicek manual.
 */
class Preflight extends Command
{
    protected $signature = 'app:preflight';

    protected $description = 'Periksa kesiapan go-live production';

    private const OK = 'OK';

    private const WARN = 'PERINGATAN';

    private const FAIL = 'GAGAL';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $results = [];

    public function handle(): int
    {
        $this->checkApplication();
        $this->checkPayments();
        $this->checkMail();
        $this->checkAccountsAndContent();
        $this->checkOperations();

        $this->table(['Status', 'Pemeriksaan', 'Keterangan'], $this->results);

        $failed = collect($this->results)->where(0, self::FAIL)->count();
        $warned = collect($this->results)->where(0, self::WARN)->count();
        $this->newLine();

        if ($failed > 0) {
            $this->error("{$failed} pemeriksaan GAGAL, {$warned} peringatan. Belum siap go-live.");

            return self::FAILURE;
        }

        $this->info("Semua syarat wajib terpenuhi ({$warned} peringatan untuk dicek manual).");

        return self::SUCCESS;
    }

    private function checkApplication(): void
    {
        $this->check(app()->environment('production'), 'APP_ENV=production', 'Sekarang: '.app()->environment().'. Di luar production robots.txt memblokir Google.');
        $this->check(! config('app.debug'), 'APP_DEBUG=false', 'Debug menampilkan detail error ke pengunjung.');
        $this->check(Str::startsWith((string) config('app.url'), 'https://'), 'APP_URL memakai https', (string) config('app.url'));
        $this->check(File::exists(public_path('storage')), 'Symlink public/storage ada', 'Jalankan: php artisan storage:link');
    }

    private function checkPayments(): void
    {
        $key = (string) config('services.xendit.secret_key');
        $this->check(Str::startsWith($key, 'xnd_production_'), 'Kunci Xendit mode live', match (true) {
            $key === '' => 'XENDIT_SECRET_KEY kosong.',
            Str::startsWith($key, 'xnd_public_') => 'Itu public key; checkout butuh secret key.',
            default => 'Masih kunci test mode (xnd_development_).',
        });
        $this->check(filled(config('services.xendit.webhook_token')), 'Token webhook Xendit terisi', 'Isi XENDIT_WEBHOOK_TOKEN dari dashboard Xendit mode live.');
        $this->check(app(LicenseTokenSigner::class)->isConfigured(), 'Private key server lisensi tersedia', 'Jalankan: php artisan license:generate-key (lalu cadangkan key-nya).');
    }

    private function checkMail(): void
    {
        $mailer = (string) config('mail.default');
        $this->check(! in_array($mailer, ['log', 'array'], true), 'Email dikirim sungguhan', "MAIL_MAILER={$mailer}");

        $from = (string) config('mail.from.address');
        $this->check(Str::endsWith($from, '@'.parse_url((string) config('app.url'), PHP_URL_HOST)), 'Alamat pengirim di domain sendiri', $from ?: 'MAIL_FROM_ADDRESS kosong.');
        $this->check(filled(config('mail.reply_to.address')), 'Reply-To ke kontak support', 'Isi SITE_CONTACT_EMAIL atau MAIL_REPLY_TO_ADDRESS.', self::WARN);
    }

    private function checkAccountsAndContent(): void
    {
        $admins = User::where('role', UserRole::Admin)->get(['id', 'email', 'two_factor_confirmed_at']);
        $this->check($admins->isNotEmpty(), 'Ada akun admin', 'Buat dengan: php artisan app:create-staff --role=admin');

        $without2fa = $admins->whereNull('two_factor_confirmed_at')->count();
        $this->check($without2fa === 0, 'Semua admin memakai 2FA', "{$without2fa} admin belum mengaktifkan 2FA (akan dipaksa saat login).", self::WARN);

        $demoStaff = User::where('email', 'like', '%@rakitide.test')->count();
        $this->check($demoStaff === 0, 'Tanpa akun demo', "{$demoStaff} akun @rakitide.test (password publik) masih ada.");

        $demo = DemoContentSeeder::demoSlugs();
        $demoArticles = Article::whereIn('slug', $demo['articles'])->count();
        $demoProducts = Product::whereIn('slug', $demo['products'])->count();
        $this->check(
            $demoArticles + $demoProducts === 0,
            'Tanpa konten demo',
            "{$demoArticles} artikel dan {$demoProducts} produk contoh dari seeder masih ada. Abaikan bila memang sudah diganti isi asli.",
            self::WARN,
        );

        $this->check(filled(config('site.contact.email')), 'Email kontak publik', 'Isi SITE_CONTACT_EMAIL.', self::WARN);
        $this->check(config('site.owner') !== config('app.name'), 'Nama pengelola di dokumen hukum', 'SITE_OWNER_NAME belum diisi; dokumen hukum memakai nama situs.', self::WARN);
    }

    private function checkOperations(): void
    {
        $this->check((bool) config('inertia.ssr.enabled'), 'SSR aktif', 'INERTIA_SSR_ENABLED=false membuat halaman sulit di-crawl.', self::WARN);

        $latest = collect(File::glob(rtrim((string) config('backup.path'), '/').'/db-*.sql.gz'))
            ->map(fn (string $file): int => File::lastModified($file))
            ->max();
        $this->check(
            $latest !== null && $latest >= now()->subHours(26)->getTimestamp(),
            'Backup database < 26 jam',
            $latest === null ? 'Belum ada backup di '.config('backup.path').'.' : 'Backup terakhir '.now()->setTimestamp($latest)->diffForHumans().'.',
            self::WARN,
        );

        $failedJobs = DB::table('failed_jobs')->count();
        $this->check($failedJobs === 0, 'Tidak ada job gagal', "{$failedJobs} job di failed_jobs (cek dengan queue:failed).", self::WARN);
    }

    private function check(bool $passed, string $label, string $detail, string $severity = self::FAIL): void
    {
        $this->results[] = [$passed ? self::OK : $severity, $label, $passed ? '' : $detail];
    }
}
