<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/articles')->assertRedirect('/login');
    }

    public function test_user_without_staff_role_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admin_pages_are_not_indexed(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('seo.noindex', true));
    }

    public function test_dashboard_hides_product_stats_from_editor(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('stats.activeProducts', null));
    }

    public function test_editor_cannot_open_product_management(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin/products')
            ->assertForbidden();

        $this->actingAs(User::factory()->editor()->create())
            ->put('/admin/products/'.$product->id, ['name' => 'Diubah'])
            ->assertForbidden();
    }

    /**
     * Matriks hak akses per role. Kunci: role => [ability, model, diizinkan].
     *
     * @return array<string, array{0: ?string, 1: string, 2: class-string, 3: bool}>
     */
    public static function permissionMatrix(): array
    {
        return [
            'admin kelola produk' => ['admin', 'update', Product::class, true],
            'editor kelola produk' => ['editor', 'update', Product::class, false],
            'non-staf kelola produk' => [null, 'update', Product::class, false],
            'admin kelola artikel' => ['admin', 'update', Article::class, true],
            'editor kelola artikel' => ['editor', 'update', Article::class, true],
            'non-staf kelola artikel' => [null, 'update', Article::class, false],
            'admin kelola kategori' => ['admin', 'delete', Category::class, true],
            'editor kelola kategori' => ['editor', 'delete', Category::class, true],
            'non-staf kelola kategori' => [null, 'delete', Category::class, false],
        ];
    }

    /**
     * @param  class-string<Article|Category|Product>  $modelClass
     */
    #[DataProvider('permissionMatrix')]
    public function test_policy_matrix(?string $role, string $ability, string $modelClass, bool $allowed): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();
        $model = $modelClass::factory()->create();

        $this->assertSame($allowed, Gate::forUser($user)->allows($ability, $model));
    }
}
