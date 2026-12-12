<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Product;
use App\Models\User;
use App\Support\ImageUploader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ImageMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /** Simpan gambar sungguhan (PNG kecil) di path berpola upload, dengan umur tertentu. */
    private function storedImage(int $ageDays = 10, string $extension = 'png'): string
    {
        $path = 'uploads/2026/12/'.Str::uuid().'.'.$extension;
        $image = imagecreatetruecolor(1200, 600);
        ob_start();
        imagepng($image);
        Storage::disk('public')->put($path, (string) ob_get_clean());
        $this->age($path, $ageDays);

        return $path;
    }

    private function age(string $path, int $days): void
    {
        touch(Storage::disk('public')->path($path), now()->subDays($days)->getTimestamp());
    }

    public function test_upload_creates_an_800px_webp_thumbnail(): void
    {
        $response = $this->actingAs(User::factory()->editor()->create())
            ->postJson('/admin/uploads/images', ['image' => UploadedFile::fake()->image('layar.png', 1600, 1000)])
            ->assertCreated();

        $thumbnail = ImageUploader::thumbnailPath($response->json('path'));
        $this->assertSame('/storage/'.$thumbnail, $response->json('thumbUrl'));
        $this->assertSame([800, 500, IMAGETYPE_WEBP], array_slice(getimagesizefromstring(Storage::disk('public')->get($thumbnail)), 0, 3));
    }

    public function test_thumbnail_url_falls_back_to_original_until_backfilled(): void
    {
        $path = $this->storedImage();
        Storage::disk('public')->put('uploads/2026/12/catatan.txt', 'bukan gambar upload');

        $this->assertSame('/storage/'.$path, ImageUploader::thumbnailUrl($path));

        $this->artisan('images:thumbnails')->expectsOutputToContain('Thumbnail dibuat: 1, gagal: 0.')->assertSuccessful();

        $this->assertSame('/storage/'.ImageUploader::thumbnailPath($path), ImageUploader::thumbnailUrl($path));
        $this->artisan('images:thumbnails')->expectsOutputToContain('Thumbnail dibuat: 0')->assertSuccessful();
    }

    public function test_prune_removes_only_old_unused_images_and_their_thumbnails(): void
    {
        $cover = $this->storedImage();
        $inBody = $this->storedImage();
        $icon = $this->storedImage();
        $gallery = $this->storedImage(extension: 'webp');
        $inDescription = $this->storedImage();
        $unused = $this->storedImage();
        $fresh = $this->storedImage(ageDays: 0);
        $this->artisan('images:thumbnails');
        $unusedThumbnail = ImageUploader::thumbnailPath($unused);
        $this->age($unusedThumbnail, 10);
        $orphanThumbnail = 'uploads/2026/12/'.Str::uuid().'.thumb.webp';
        Storage::disk('public')->put($orphanThumbnail, 'x');
        $this->age($orphanThumbnail, 10);

        Article::factory()->draft()->create(['cover_image' => $cover, 'body' => "Teks\n\n![Langkah](/storage/{$inBody})"]);
        Product::factory()->create([
            'icon_image' => $icon,
            'gallery' => [['path' => $gallery, 'alt' => null]],
            'description' => "![Fitur](/storage/{$inDescription})",
        ]);

        $this->artisan('images:prune', ['--dry-run' => true])->expectsOutputToContain('Akan dihapus: 3 file.')->assertSuccessful();
        Storage::disk('public')->assertExists($unused);

        $this->artisan('images:prune')->expectsOutputToContain('Dihapus: 3 file.')->assertSuccessful();

        Storage::disk('public')->assertMissing([$unused, $unusedThumbnail, $orphanThumbnail]);
        foreach ([$cover, $inBody, $icon, $gallery, $inDescription, $fresh] as $kept) {
            Storage::disk('public')->assertExists([$kept, ImageUploader::thumbnailPath($kept)]);
        }
    }
}
