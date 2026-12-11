<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\ImageUploader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_editor_uploads_image_that_is_reencoded_and_downscaled(): void
    {
        $response = $this->actingAs(User::factory()->editor()->create())
            ->postJson('/admin/uploads/images', ['image' => UploadedFile::fake()->image('foto.jpg', 3000, 1500)])
            ->assertCreated()
            ->assertJson(['width' => ImageUploader::MAX_SIDE, 'height' => 1000]);

        $path = $response->json('path');
        $this->assertMatchesRegularExpression(ImageUploader::PATH_PATTERN, $path);
        $this->assertSame('/storage/'.$path, $response->json('url'));
        Storage::disk('public')->assertExists($path);
        $this->assertSame([ImageUploader::MAX_SIDE, 1000], array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2));
        $this->assertSame('image.uploaded', AuditLog::sole()->action);
    }

    /**
     * @return array<string, array{0: UploadedFile}>
     */
    public static function invalidFiles(): array
    {
        return [
            'svg (bisa memuat script)' => [UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml')],
            'pdf' => [UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')],
            'gif' => [UploadedFile::fake()->image('animasi.gif')],
            'lebih dari 5 MB' => [UploadedFile::fake()->image('besar.jpg')->size(6000)],
            'teks berekstensi jpg' => [UploadedFile::fake()->createWithContent('palsu.jpg', '<?php echo 1;')],
        ];
    }

    #[DataProvider('invalidFiles')]
    public function test_rejects_invalid_files(UploadedFile $file): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->postJson('/admin/uploads/images', ['image' => $file])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_only_staff_can_upload(): void
    {
        $file = UploadedFile::fake()->image('foto.png');

        $this->postJson('/admin/uploads/images', ['image' => $file])->assertUnauthorized();
        $this->actingAs(User::factory()->create())
            ->postJson('/admin/uploads/images', ['image' => $file])
            ->assertForbidden();
    }

    public function test_article_cover_must_be_an_existing_upload(): void
    {
        $editor = User::factory()->editor()->create();
        $payload = [
            'title' => 'Artikel bersampul',
            'body' => 'Isi.',
            'status' => Article::STATUS_PUBLISHED,
        ];

        foreach (['../../.env', 'uploads/2026/12/00000000-0000-0000-0000-000000000000.jpg'] as $path) {
            $this->actingAs($editor)
                ->post('/admin/articles', [...$payload, 'cover_image' => $path])
                ->assertSessionHasErrors('cover_image');
        }

        $path = $this->actingAs($editor)
            ->postJson('/admin/uploads/images', ['image' => UploadedFile::fake()->image('sampul.png', 1200, 675)])
            ->json('path');

        $this->actingAs($editor)
            ->post('/admin/articles', [...$payload, 'cover_image' => $path])
            ->assertSessionHasNoErrors();

        $article = Article::sole();
        $this->assertSame($path, $article->cover_image);

        $this->get('/artikel/'.$article->slug)
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.url('/storage/'.$path).'">', false)
            ->assertSee('summary_large_image');
    }
}
