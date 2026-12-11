<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Product;
use App\Models\SlugRedirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SlugRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_changing_article_slug_in_admin_redirects_old_url_permanently(): void
    {
        $article = Article::factory()->create(['title' => 'Judul Lama', 'slug' => 'judul-lama']);

        $this->actingAs(User::factory()->editor()->create())
            ->put('/admin/articles/'.$article->id, [
                'title' => 'Judul Baru',
                'slug' => '',
                'body' => $article->body,
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => $article->published_at->timezone(config('app.display_timezone'))->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('judul-baru', $article->refresh()->slug);
        $this->get('/artikel/judul-lama')->assertStatus(301)->assertRedirect('/artikel/judul-baru');
        $this->get('/artikel/judul-baru')->assertOk();
    }

    public function test_every_old_slug_redirects_straight_to_the_current_one(): void
    {
        $article = Article::factory()->create(['slug' => 'a']);
        $article->update(['slug' => 'b']);
        $article->update(['slug' => 'c']);

        $this->get('/artikel/a')->assertStatus(301)->assertRedirect('/artikel/c');
        $this->get('/artikel/b')->assertStatus(301)->assertRedirect('/artikel/c');
    }

    public function test_live_slug_wins_over_an_old_redirect(): void
    {
        $first = Article::factory()->create(['slug' => 'tutorial']);
        $first->update(['slug' => 'tutorial-lama']);
        $second = Article::factory()->create(['slug' => 'tutorial']);

        $this->get('/artikel/tutorial')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('article.title', $second->title));
        $this->assertDatabaseMissing('slug_redirects', ['old_slug' => 'tutorial']);

        $first->update(['slug' => 'tutorial-baru']);
        $this->get('/artikel/tutorial-lama')->assertRedirect('/artikel/tutorial-baru');
    }

    public function test_reverting_to_a_previous_slug_does_not_redirect_to_itself(): void
    {
        $article = Article::factory()->create(['slug' => 'asli']);
        $article->update(['slug' => 'sementara']);
        $article->update(['slug' => 'asli']);

        $this->get('/artikel/asli')->assertOk();
        $this->get('/artikel/sementara')->assertRedirect('/artikel/asli');
        $this->assertSame(['sementara'], $article->slugRedirects()->pluck('old_slug')->all());
    }

    public function test_old_slug_of_hidden_or_deleted_content_returns_404(): void
    {
        $draft = Article::factory()->create(['slug' => 'draf-lama']);
        $draft->update(['slug' => 'draf-baru', 'status' => Article::STATUS_DRAFT]);
        $this->get('/artikel/draf-lama')->assertNotFound();

        $deleted = Article::factory()->create(['slug' => 'hapus-lama']);
        $deleted->update(['slug' => 'hapus-baru']);
        $deleted->delete();

        $this->get('/artikel/hapus-lama')->assertNotFound();
        $this->assertSame(0, SlugRedirect::where('old_slug', 'hapus-lama')->count());
    }

    public function test_product_slug_change_redirects_and_redirects_are_scoped_per_type(): void
    {
        $product = Product::factory()->create(['slug' => 'aplikasi-kasir']);
        $product->update(['slug' => 'kasir-pro']);
        $article = Article::factory()->create(['slug' => 'panduan']);
        $article->update(['slug' => 'panduan-baru']);

        $this->get('/produk/aplikasi-kasir')->assertStatus(301)->assertRedirect('/produk/kasir-pro');
        $this->get('/produk/panduan')->assertNotFound();
        $this->get('/artikel/aplikasi-kasir')->assertNotFound();
    }
}
