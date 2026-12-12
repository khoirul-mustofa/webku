<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\License;
use App\Models\LicenseDownload;
use App\Models\Product;
use App\Models\ProductRelease;
use App\Models\User;
use App\Services\Releases\ProductReleaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ProductReleaseTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        array_map(fn (string $path) => @unlink($path), $this->temporaryFiles);

        parent::tearDown();
    }

    public function test_admin_uploads_a_release_and_watermark_files_are_detected(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/products/{$product->id}/releases", [
                'version' => '3.0.0',
                'released_at' => '2026-12-12',
                'notes' => '- Rilis pertama',
                'file' => new UploadedFile($this->makeZip(), 'web-school-3.0.0.zip', 'application/zip', null, true),
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn (string $message) => str_contains($message, '2 file'));

        $release = ProductRelease::sole();
        $this->assertSame('3.0.0', $release->version);
        $this->assertSame('web-school-3.0.0.zip', $release->file_name);
        $this->assertEqualsCanonicalizing(['config/app.php', 'app/Support/Build.php'], $release->watermark_entries);
        Storage::disk('local')->assertExists($release->file_path);
        $this->assertStringStartsWith('releases/'.$product->id.'/', $release->file_path);
        $this->assertSame('release.created', AuditLog::sole()->action);
    }

    public function test_upload_rejects_duplicate_versions_non_zip_files_and_editors(): void
    {
        $product = Product::factory()->create();
        ProductRelease::factory()->for($product)->create(['version' => '3.0.0']);
        $admin = User::factory()->admin()->create();
        $payload = fn (array $overrides = []): array => [
            'version' => '3.0.1',
            'released_at' => '2026-12-12',
            'file' => new UploadedFile($this->makeZip(), 'rilis.zip', 'application/zip', null, true),
            ...$overrides,
        ];

        $this->actingAs($admin)->post("/admin/products/{$product->id}/releases", $payload(['version' => '3.0.0']))
            ->assertSessionHasErrors('version');
        $this->actingAs($admin)->post("/admin/products/{$product->id}/releases", $payload(['file' => UploadedFile::fake()->create('rilis.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('file');
        $this->actingAs(User::factory()->editor()->create())->post("/admin/products/{$product->id}/releases", $payload())
            ->assertForbidden();

        $this->assertSame(1, ProductRelease::count());
    }

    public function test_admin_can_delete_a_release_with_its_file(): void
    {
        $release = $this->storedRelease(Product::factory()->create());

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/products/{$release->product_id}/releases/{$release->id}")
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($release);
        Storage::disk('local')->assertMissing($release->file_path);
    }

    public function test_license_holder_downloads_a_watermarked_copy(): void
    {
        $license = License::factory()->forApp()->create(['product_name' => 'Web School Pro']);
        $release = $this->storedRelease($license->product, '3.0.0');

        $response = $this->actingAs($license->user)
            ->get("/akun/lisensi/{$license->id}/unduh/{$release->id}")
            ->assertOk()
            ->assertDownload('web-school-pro-3.0.0.zip');

        $path = $response->baseResponse->getFile()->getPathname();
        $this->temporaryFiles[] = $path;
        $zip = new ZipArchive;
        $zip->open($path);
        $fingerprint = ProductReleaseService::fingerprint($license);

        $this->assertStringContainsString($fingerprint, $zip->getFromName('config/app.php'));
        $this->assertStringNotContainsString(ProductRelease::WATERMARK_PLACEHOLDER, $zip->getFromName('app/Support/Build.php'));
        $this->assertStringNotContainsString($license->key, $zip->getFromName('config/app.php'));
        $this->assertSame('binary-asset', $zip->getFromName('public/logo.png'));
        $zip->close();

        // File asli di server tidak ikut berubah.
        $original = new ZipArchive;
        $original->open(Storage::disk('local')->path($release->file_path));
        $this->assertStringContainsString(ProductRelease::WATERMARK_PLACEHOLDER, $original->getFromName('config/app.php'));
        $original->close();

        $this->assertSame($license->id, LicenseDownload::sole()->license_id);
    }

    public function test_downloads_outside_the_license_are_refused(): void
    {
        $license = License::factory()->forApp()->create(['updates_until' => now()->addMonth()]);
        $later = $this->storedRelease($license->product, '4.0.0', now()->addMonths(2));
        $otherProduct = $this->storedRelease(Product::factory()->create(), '1.0.0');
        $covered = $this->storedRelease($license->product, '3.0.0');
        $url = fn (License $owner, ProductRelease $release): string => "/akun/lisensi/{$owner->id}/unduh/{$release->id}";

        $this->actingAs($license->user)->get($url($license, $later))->assertForbidden();
        $this->actingAs($license->user)->get($url($license, $otherProduct))->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url($license, $covered))->assertNotFound();

        $license->forceFill(['status' => 'revoked', 'revoked_at' => now()])->save();
        $this->actingAs($license->user)->get($url($license, $covered))->assertForbidden();

        $this->assertSame(0, LicenseDownload::count());
    }

    public function test_dashboard_lists_releases_with_download_links_only_when_covered(): void
    {
        $license = License::factory()->forApp()->create(['updates_until' => now()->addMonth()]);
        $this->storedRelease($license->product, '3.0.0');
        $this->storedRelease($license->product, '4.0.0', now()->addMonths(2));

        $this->actingAs($license->user)
            ->get('/akun')
            ->assertInertia(fn ($page) => $page
                ->has('licenses.0.releases', 2)
                ->where('licenses.0.releases.0.version', '4.0.0')
                ->where('licenses.0.releases.0.covered', false)
                ->where('licenses.0.releases.0.downloadUrl', null)
                ->where('licenses.0.releases.1.version', '3.0.0')
                ->where('licenses.0.releases.1.covered', true)
                ->whereType('licenses.0.releases.1.downloadUrl', 'string'));
    }

    public function test_release_can_be_added_from_the_command_line(): void
    {
        $product = Product::factory()->create(['slug' => 'web-school-pro']);
        $notes = tempnam(sys_get_temp_dir(), 'notes-');
        $this->temporaryFiles[] = $notes;
        file_put_contents($notes, '- Perbaikan bug');

        $this->artisan('releases:add', ['product' => 'web-school-pro', 'version' => '3.0.0', 'file' => $this->makeZip(), '--notes' => $notes, '--date' => '2026-12-12'])
            ->expectsOutputToContain('Watermark di 2 file')
            ->assertSuccessful();

        $release = $product->releases()->sole();
        $this->assertSame('- Perbaikan bug', $release->notes);

        $this->artisan('releases:add', ['product' => 'web-school-pro', 'version' => '3.0.0', 'file' => $this->makeZip()])
            ->expectsOutputToContain('sudah ada')
            ->assertFailed();
    }

    private function storedRelease(Product $product, string $version = '3.0.0', ?\DateTimeInterface $releasedAt = null): ProductRelease
    {
        return app(ProductReleaseService::class)->store(
            product: $product,
            sourcePath: $this->makeZip(),
            originalName: 'rilis.zip',
            version: $version,
            notes: null,
            releasedAt: Carbon::instance($releasedAt ?? now()->subDay()),
        );
    }

    private function makeZip(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'release-test-');
        $this->temporaryFiles[] = $path;

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('config/app.php', "<?php return ['build' => '".ProductRelease::WATERMARK_PLACEHOLDER."'];");
        $zip->addFromString('app/Support/Build.php', '<?php // '.ProductRelease::WATERMARK_PLACEHOLDER);
        $zip->addFromString('README.md', 'Web School');
        $zip->addFromString('public/logo.png', 'binary-asset');
        $zip->close();

        return $path;
    }
}
