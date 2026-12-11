<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_index_shows_article_counts(): void
    {
        $category = Category::factory()->create(['name' => 'Laravel']);
        Article::factory()->count(2)->for($category)->create();

        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin/categories')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Categories/Index')
                ->where('categories.data.0.name', 'Laravel')
                ->where('categories.data.0.articlesCount', 2));
    }

    public function test_editor_can_create_category_with_generated_slug(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/categories', ['name' => 'Tips & Trik', 'slug' => '', 'description' => ''])
            ->assertRedirect('/admin/categories');

        $this->assertDatabaseHas('categories', ['name' => 'Tips & Trik', 'slug' => 'tips-trik']);
    }

    public function test_store_requires_name(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/categories', ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Nama wajib diisi.']);
    }

    public function test_update_changes_category(): void
    {
        $category = Category::factory()->create(['slug' => 'lama']);

        $this->actingAs(User::factory()->editor()->create())
            ->put('/admin/categories/'.$category->id, ['name' => 'Baru', 'slug' => 'baru', 'description' => 'Deskripsi'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Baru', 'slug' => 'baru']);
    }

    public function test_deleting_category_keeps_its_articles(): void
    {
        $category = Category::factory()->create();
        $article = Article::factory()->for($category)->create();

        $this->actingAs(User::factory()->editor()->create())
            ->delete('/admin/categories/'.$category->id)
            ->assertRedirect('/admin/categories');

        $this->assertModelMissing($category);
        $this->assertNull($article->fresh()->category_id);
    }
}
