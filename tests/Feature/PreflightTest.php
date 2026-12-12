<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\UsesLicenseSigningKey;
use Tests\TestCase;

class PreflightTest extends TestCase
{
    use RefreshDatabase;
    use UsesLicenseSigningKey;

    private string $backupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backupDir = sys_get_temp_dir().'/preflight-'.uniqid();
        File::ensureDirectoryExists($this->backupDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupDir);

        parent::tearDown();
    }

    public function test_reports_blockers_outside_a_production_setup(): void
    {
        User::factory()->create(['email' => 'admin@rakitide.test']);
        config(['services.xendit.secret_key' => 'xnd_development_abc', 'mail.default' => 'log', 'licensing.signing_key_path' => $this->backupDir.'/missing.pem']);

        $this->artisan('app:preflight')
            ->expectsOutputToContain('APP_ENV=production')
            ->expectsOutputToContain('Masih kunci test mode')
            ->expectsOutputToContain('1 akun @rakitide.test')
            ->expectsOutputToContain('license:generate-key')
            ->expectsOutputToContain('Belum siap go-live')
            ->assertFailed();
    }

    public function test_passes_when_production_requirements_are_met(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false,
            'app.url' => 'https://rakitide.my.id',
            'services.xendit.secret_key' => 'xnd_production_abc',
            'services.xendit.webhook_token' => 'token',
            'mail.default' => 'smtp',
            'mail.from.address' => 'noreply@rakitide.my.id',
            'mail.reply_to.address' => 'support@rakitide.my.id',
            'site.contact.email' => 'support@rakitide.my.id',
            'site.owner' => 'Pemilik Contoh',
            'inertia.ssr.enabled' => true,
            'backup.path' => $this->backupDir,
        ]);
        $this->useLicenseSigningKey();
        File::put($this->backupDir.'/db-20261212T190000Z.sql.gz', 'x');
        User::factory()->admin()->create(['two_factor_confirmed_at' => now()]);
        // Clone baru belum punya symlink; storage:link adalah langkah setup standar.
        if (! File::exists(public_path('storage'))) {
            $this->artisan('storage:link');
        }

        $this->artisan('app:preflight')
            ->expectsOutputToContain('Semua syarat wajib terpenuhi (0 peringatan')
            ->assertSuccessful();
    }
}
