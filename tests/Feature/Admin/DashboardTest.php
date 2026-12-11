<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_dashboard_summarises_content(): void
    {
        $category = Category::factory()->create(['name' => 'Laravel']);
        Article::factory()->count(2)->for($category)->create(['published_at' => now()->subDays(3)]);
        Article::factory()->for($category)->create(['published_at' => now()->subDays(45)]);
        Article::factory()->for($category)->draft()->create();
        Article::factory()->for($category)->create(['title' => 'Terbit lusa', 'published_at' => now()->addDays(2)]);
        Article::factory()->for($category)->create(['title' => 'Terbit besok', 'published_at' => now()->addDay()]);
        Product::factory()->create();
        Product::factory()->draft()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('stats.publishedArticles', 3)
                ->where('stats.publishedLast30Days', 2)
                ->where('stats.draftArticles', 1)
                ->where('stats.scheduledArticles', 2)
                ->where('stats.activeProducts', 1)
                ->where('stats.draftProducts', 1)
                ->has('recentArticles', 5)
                // Jadwal diurutkan dari yang paling dekat.
                ->where('upcomingArticles.0.title', 'Terbit besok')
                ->where('upcomingArticles.1.title', 'Terbit lusa')
                // Hanya artikel yang sudah terbit dihitung per kategori.
                ->where('topCategories.0.name', 'Laravel')
                ->where('topCategories.0.articles', 3)
                ->where('twoFactorEnabled', true));
    }

    public function test_dashboard_hides_product_stats_from_editor(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.activeProducts', null)
                ->where('stats.draftProducts', null)
                ->where('twoFactorEnabled', false));
    }

    public function test_dashboard_renders_with_empty_database(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('recentArticles', 0)
                ->has('upcomingArticles', 0)
                ->has('topCategories', 0));
    }

    public function test_sidebar_preference_cookie_is_shared_unencrypted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->where('adminSidebarCollapsed', false));

        // Cookie ditulis JS tanpa enkripsi; server harus tetap membacanya.
        $this->actingAs($admin)
            ->withUnencryptedCookie('admin_sidebar', 'collapsed')
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->where('adminSidebarCollapsed', true));
    }
}
