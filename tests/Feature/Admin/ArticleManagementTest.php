<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ArticleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'title' => 'Belajar Vue 3 dari Nol',
            'slug' => '',
            'category_id' => null,
            'excerpt' => 'Ringkasan singkat.',
            'body' => "## Pendahuluan\n\nIsi artikel.",
            'meta_title' => '',
            'meta_description' => '',
            'status' => Article::STATUS_DRAFT,
            'published_at' => '',
            ...$overrides,
        ];
    }

    public function test_index_filters_by_search_and_status(): void
    {
        Article::factory()->create(['title' => 'Tutorial Laravel']);
        Article::factory()->draft()->create(['title' => 'Draft Laravel']);
        Article::factory()->create(['title' => 'Tutorial Vue']);

        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin/articles?q=Laravel&status=draft')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Articles/Index')
                ->has('articles.data', 1)
                ->where('articles.data.0.title', 'Draft Laravel')
                ->where('articles.data.0.state', 'draft'));
    }

    public function test_index_rejects_unknown_status_filter(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin/articles?status=hapus')
            ->assertSessionHasErrors('status');
    }

    public function test_editor_can_create_draft_with_generated_slug(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)
            ->post('/admin/articles', $this->validPayload())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $article = Article::sole();
        $this->assertSame('belajar-vue-3-dari-nol', $article->slug);
        $this->assertSame($editor->id, $article->author_id);
        $this->assertSame(Article::STATUS_DRAFT, $article->status);
        $this->assertNull($article->published_at);
    }

    public function test_generated_slug_gets_suffix_when_taken(): void
    {
        Article::factory()->create(['slug' => 'belajar-vue-3-dari-nol']);

        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/articles', $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('articles', ['slug' => 'belajar-vue-3-dari-nol-2']);
    }

    public function test_publishing_without_date_publishes_now(): void
    {
        Carbon::setTestNow('2026-12-11 10:00:00');

        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/articles', $this->validPayload(['status' => Article::STATUS_PUBLISHED]))
            ->assertSessionHasNoErrors();

        $article = Article::sole();
        $this->assertTrue($article->published_at->equalTo(now()));
        $this->get(route('articles.show', $article->slug))->assertOk();
    }

    public function test_publish_date_is_read_in_display_timezone(): void
    {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/articles', $this->validPayload([
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => '2030-01-15T09:30',
            ]))
            ->assertSessionHasNoErrors();

        // 09:30 WIB = 02:30 UTC.
        $this->assertSame('2030-01-15 02:30:00', Article::sole()->published_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_store_requires_title_body_and_status(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/articles', [])
            ->assertSessionHasErrors([
                'title' => 'Judul wajib diisi.',
                'body' => 'Isi artikel wajib diisi.',
                'status' => 'Status wajib diisi.',
            ]);

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_store_rejects_invalid_and_duplicate_slug(): void
    {
        Article::factory()->create(['slug' => 'sudah-ada']);
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)
            ->post('/admin/articles', $this->validPayload(['slug' => 'Bukan Slug!']))
            ->assertSessionHasErrors(['slug' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.']);

        $this->actingAs($editor)
            ->post('/admin/articles', $this->validPayload(['slug' => 'sudah-ada']))
            ->assertSessionHasErrors(['slug' => 'Slug sudah dipakai.']);
    }

    public function test_store_rejects_unknown_category(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/articles', $this->validPayload(['category_id' => 9999]))
            ->assertSessionHasErrors(['category_id' => 'Kategori yang dipilih tidak valid.']);
    }

    public function test_author_cannot_be_set_through_the_form(): void
    {
        $editor = User::factory()->editor()->create();
        $other = User::factory()->admin()->create();

        $this->actingAs($editor)
            ->post('/admin/articles', $this->validPayload(['author_id' => $other->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($editor->id, Article::sole()->author_id);
    }

    public function test_update_keeps_own_slug_and_original_publish_date(): void
    {
        $article = Article::factory()->create(['slug' => 'judul-lama', 'published_at' => now()->subWeek()]);
        $originalPublishedAt = $article->published_at;
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->editor()->create())
            ->put('/admin/articles/'.$article->id, $this->validPayload([
                'title' => 'Judul Baru',
                'slug' => 'judul-lama',
                'category_id' => $category->id,
                'status' => Article::STATUS_PUBLISHED,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/articles/'.$article->id.'/edit');

        $article->refresh();
        $this->assertSame('Judul Baru', $article->title);
        $this->assertSame('judul-lama', $article->slug);
        $this->assertSame($category->id, $article->category_id);
        $this->assertTrue($article->published_at->equalTo($originalPublishedAt));
    }

    public function test_resubmitting_form_publish_date_keeps_original_seconds(): void
    {
        $article = Article::factory()->create(['published_at' => Carbon::parse('2026-11-11 00:56:42', 'UTC')]);

        $this->actingAs(User::factory()->editor()->create())
            ->put('/admin/articles/'.$article->id, $this->validPayload([
                'status' => Article::STATUS_PUBLISHED,
                // Nilai input datetime-local dari form edit (tanpa detik, zona waktu tampilan).
                'published_at' => '2026-11-11T07:56',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-11-11 00:56:42', $article->refresh()->published_at->format('Y-m-d H:i:s'));
    }

    public function test_unpublishing_removes_article_from_public_site(): void
    {
        $article = Article::factory()->create();

        $this->actingAs(User::factory()->editor()->create())
            ->put('/admin/articles/'.$article->id, $this->validPayload(['status' => Article::STATUS_DRAFT]))
            ->assertSessionHasNoErrors();

        $this->get(route('articles.show', $article->slug))->assertNotFound();
    }

    public function test_editor_can_delete_article(): void
    {
        $article = Article::factory()->create();

        $this->actingAs(User::factory()->editor()->create())
            ->delete('/admin/articles/'.$article->id)
            ->assertRedirect('/admin/articles');

        $this->assertModelMissing($article);
    }

    public function test_non_staff_cannot_create_article(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/articles', $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('articles', 0);
    }
}
