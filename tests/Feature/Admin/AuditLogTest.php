<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_creating_article_is_recorded_with_actor_and_ip(): void
    {
        $editor = User::factory()->editor()->create(['name' => 'Editor Satu']);

        $this->actingAs($editor)
            ->post('/admin/articles', ['title' => 'Belajar Laravel', 'body' => 'Isi.', 'status' => 'draft'], ['REMOTE_ADDR' => '203.0.113.7'])
            ->assertRedirect();

        $log = AuditLog::sole();
        $this->assertSame('article.created', $log->action);
        $this->assertSame($editor->id, $log->user_id);
        $this->assertSame('Editor Satu', $log->actor_name);
        $this->assertSame('article', $log->subject_type);
        $this->assertSame(Article::sole()->id, $log->subject_id);
        $this->assertSame('Belajar Laravel', $log->subject_label);
        $this->assertSame('203.0.113.7', $log->ip_address);
    }

    public function test_update_records_only_changed_fields_and_skips_no_op(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['name' => 'Kasir Pro', 'price' => 150000]);
        $payload = [
            'name' => 'Kasir Pro',
            'slug' => $product->slug,
            'tagline' => $product->tagline,
            'description' => $product->description,
            'price' => 175000,
            'version' => $product->version,
            'status' => $product->status,
        ];

        $this->actingAs($admin)->put("/admin/products/{$product->id}", $payload)->assertRedirect();
        $this->actingAs($admin)->put("/admin/products/{$product->id}", $payload)->assertRedirect();

        $log = AuditLog::sole();
        $this->assertSame('product.updated', $log->action);
        $this->assertSame(['price' => ['from' => 150000, 'to' => 175000]], $log->changes);
    }

    public function test_deleted_subject_keeps_its_label_in_the_log(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['name' => 'Tutorial']);

        $this->actingAs($admin)->delete("/admin/categories/{$category->id}")->assertRedirect();

        $this->actingAs($admin)
            ->get('/admin/audit-log')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.action', 'category.deleted')
                ->where('logs.data.0.subjectLabel', 'Tutorial')
                ->where('logs.data.0.subjectUrl', null));
    }

    public function test_role_change_from_console_is_recorded_without_hidden_attributes(): void
    {
        $user = User::factory()->editor()->create(['email' => 'staf@example.test']);

        $this->artisan('app:create-staff', ['--email' => 'staf@example.test', '--role' => 'admin'])->assertSuccessful();

        $log = AuditLog::sole();
        $this->assertSame('user.role_changed', $log->action);
        $this->assertNull($log->user_id);
        $this->assertSame('Konsol (CLI)', $log->actor_name);
        $this->assertSame($user->id, $log->subject_id);
        $this->assertSame(['role' => ['from' => UserRole::Editor->value, 'to' => UserRole::Admin->value]], $log->changes);
    }

    public function test_password_change_and_two_factor_disable_are_recorded(): void
    {
        $editor = User::factory()->editor()->withTwoFactor()->create();

        $this->actingAs($editor)
            ->put('/user/password', [
                'current_password' => 'password',
                'password' => 'rahasia-baru-123',
                'password_confirmation' => 'rahasia-baru-123',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($editor)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete('/user/two-factor-authentication')
            ->assertSessionHasNoErrors();

        $this->assertSame(
            ['user.password_changed', 'user.two_factor_disabled'],
            AuditLog::orderBy('id')->pluck('action')->all(),
        );
        $this->assertNull(AuditLog::first()->changes, 'Password atau hash-nya tidak boleh masuk audit log.');
    }

    public function test_index_filters_by_subject_type_and_staff(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();
        $article = Article::factory()->create();
        AuditLog::record('article.updated', $article, actor: $editor);
        AuditLog::record('category.created', Category::factory()->create(), actor: $editor);
        AuditLog::record('article.deleted', $article, actor: $admin);

        $this->actingAs($admin)
            ->get("/admin/audit-log?type=article&user={$editor->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.action', 'article.updated')
                ->where('logs.data.0.subjectUrl', route('admin.articles.edit', $article))
                ->where('filters', ['type' => 'article', 'user' => (string) $editor->id]));
    }

    public function test_editor_cannot_view_audit_log(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin/audit-log')
            ->assertForbidden();
    }
}
