<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_home_shows_latest_published_content(): void
    {
        Article::factory()->create(['title' => 'Artikel Terbit']);
        Article::factory()->draft()->create(['title' => 'Artikel Draft']);
        Product::factory()->create(['name' => 'Aplikasi Aktif']);
        Product::factory()->draft()->create(['name' => 'Produk Draft']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('articles', 1)
                ->where('articles.0.title', 'Artikel Terbit')
                ->has('products', 1)
                ->where('products.0.name', 'Aplikasi Aktif'));
    }

    public function test_home_renders_with_empty_content(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('articles', 0)
            ->has('products', 0));
    }

    public function test_article_index_lists_only_published_articles(): void
    {
        Article::factory()->create(['title' => 'Sudah Terbit']);
        Article::factory()->draft()->create(['title' => 'Masih Draft']);
        Article::factory()->scheduled()->create(['title' => 'Terjadwal Nanti']);

        $this->get(route('articles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Articles/Index')
                ->has('articles.data', 1)
                ->where('articles.data.0.title', 'Sudah Terbit'));
    }

    public function test_article_index_is_paginated_with_page_canonical(): void
    {
        Article::factory()->count(10)->create();

        $this->get(route('articles.index'))
            ->assertInertia(fn (Assert $page) => $page->has('articles.data', 9)->where('articles.meta.last_page', 2));

        $this->get(route('articles.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('articles.index').'?page=2">', false)
            ->assertInertia(fn (Assert $page) => $page->has('articles.data', 1));
    }

    public function test_article_show_renders_seo_metadata_and_structured_data(): void
    {
        $article = Article::factory()->create([
            'title' => 'Judul Artikel',
            'meta_description' => 'Deskripsi khusus SEO.',
        ]);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('<title>Judul Artikel | '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Deskripsi khusus SEO.">', false)
            ->assertSee('<link rel="canonical" href="'.route('articles.show', $article->slug).'">', false)
            ->assertSee('"@type":"Article"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Articles/Show')
                ->where('article.title', 'Judul Artikel')
                ->has('article.bodyHtml'));
    }

    public function test_unpublished_or_missing_articles_return_noindex_404(): void
    {
        $draft = Article::factory()->draft()->create();
        $scheduled = Article::factory()->scheduled()->create();

        $this->get(route('articles.show', $draft->slug))->assertNotFound();
        $this->get(route('articles.show', $scheduled->slug))->assertNotFound();
        $this->get('/artikel/tidak-ada')
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
    }

    public function test_article_body_escapes_raw_html(): void
    {
        $article = Article::factory()->create([
            'body' => "Paragraf aman.\n\n<script>alert('xss')</script>\n\n[tautan](javascript:alert(1))",
        ]);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('article.bodyHtml', function (string $html) {
                return ! str_contains($html, '<script>') && ! str_contains($html, 'href="javascript:');
            }));
    }

    public function test_category_page_filters_articles(): void
    {
        $laravel = Category::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $devops = Category::factory()->create(['name' => 'DevOps', 'slug' => 'devops']);
        Article::factory()->for($laravel)->create(['title' => 'Tentang Laravel']);
        Article::factory()->for($devops)->create(['title' => 'Tentang Server']);

        $this->get(route('categories.show', $laravel))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Articles/Index')
                ->where('currentCategory.slug', 'laravel')
                ->has('articles.data', 1)
                ->where('articles.data.0.title', 'Tentang Laravel'));

        $this->get('/kategori/tidak-ada')->assertNotFound();
    }

    public function test_article_category_is_sent_without_resource_wrapper(): void
    {
        $category = Category::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $article = Article::factory()->for($category)->create();

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('articles.0.category.name', 'Laravel')
                ->where('articles.0.category.url', route('categories.show', 'laravel')));

        $this->get(route('articles.index'))
            ->assertInertia(fn (Assert $page) => $page->where('articles.data.0.category.name', 'Laravel'));

        $this->get(route('articles.show', $article->slug))
            ->assertInertia(fn (Assert $page) => $page->where('article.category.name', 'Laravel'));
    }

    public function test_product_pages_show_only_active_products(): void
    {
        $active = Product::factory()->create(['name' => 'Rakit Kasir', 'price' => 299000]);
        $draft = Product::factory()->draft()->create(['name' => 'Produk Rahasia']);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Index')
                ->has('products.data', 1)
                ->where('products.data.0.name', 'Rakit Kasir'));

        $this->get(route('products.show', $active->slug))
            ->assertOk()
            ->assertSee('"@type":"SoftwareApplication"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Show')
                ->where('product.price', 299000)
                ->where('product.formattedPrice', fn (string $v) => str_contains($v, '299.000')));

        $this->get(route('products.show', $draft->slug))->assertNotFound();
    }

    public function test_product_page_shows_the_regular_price_struck_through_during_a_promo(): void
    {
        $product = Product::factory()->create(['price' => 749000, 'sale_price' => 549000, 'sale_ends_at' => now()->addDays(2)]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('"price":"549000"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.price', 549000)
                ->where('product.formattedPrice', fn (string $v) => str_contains($v, '549.000'))
                ->where('product.formattedRegularPrice', fn (string $v) => str_contains($v, '749.000'))
                ->where('product.saleEndsAt', fn (string $v) => str_ends_with($v, 'WIB')));

        $product->update(['sale_ends_at' => now()->subMinute()]);

        $this->get(route('products.show', $product->slug))
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.price', 749000)
                ->where('product.formattedRegularPrice', null)
                ->where('product.saleEndsAt', null));
    }

    public function test_sitemap_lists_only_public_urls(): void
    {
        $published = Article::factory()->create();
        $draft = Article::factory()->draft()->create();
        $product = Product::factory()->create();

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee(route('articles.show', $published->slug), false)
            ->assertSee(route('products.show', $product->slug), false)
            ->assertDontSee(route('articles.show', $draft->slug), false);
    }

    public function test_robots_blocks_indexing_outside_production(): void
    {
        $this->get(route('robots'))
            ->assertOk()
            ->assertSee('Disallow: /')
            ->assertSee('Sitemap: '.route('sitemap'));
    }
}
