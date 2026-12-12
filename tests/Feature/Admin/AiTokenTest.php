<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AiTokenController;
use App\Http\Middleware\EnsureMcpContentToken;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AiTokenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function confirmed(): static
    {
        return $this->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_page_requires_password_confirmation(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get('/admin/akun/token-ai')
            ->assertRedirect('/user/confirm-password');
    }

    public function test_customer_cannot_open_token_page(): void
    {
        $this->actingAs(User::factory()->create())->confirmed()->get('/admin/akun/token-ai')->assertForbidden();
    }

    public function test_staff_creates_a_draft_only_token_shown_once(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->confirmed()
            ->post('/admin/akun/token-ai', ['name' => 'Claude Desktop', 'days' => 30])
            ->assertRedirect('/admin/akun/token-ai')
            ->assertSessionHas('newToken');

        $token = PersonalAccessToken::sole();
        $this->assertSame(['content:draft'], $token->abilities);
        $this->assertTrue($token->expires_at->between(now()->addDays(29), now()->addDays(31)));
        $this->assertDatabaseHas(AuditLog::class, ['action' => 'user.ai_token_created', 'user_id' => $editor->id]);

        $this->actingAs($editor)->confirmed()->get('/admin/akun/token-ai')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Account/AiTokens')
                ->has('tokens', 1)
                ->where('tokens.0.name', 'Claude Desktop')
                ->where('newToken', fn (?string $plain): bool => $plain !== null && $token->is(PersonalAccessToken::findToken($plain)))
                ->where('endpoint', route('mcp.content')));
    }

    public function test_rejects_invalid_lifetime_and_too_many_tokens(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->confirmed()
            ->post('/admin/akun/token-ai', ['name' => 'Selamanya', 'days' => 365])
            ->assertSessionHasErrors('days');

        foreach (range(1, AiTokenController::MAX_ACTIVE_TOKENS) as $i) {
            $editor->createToken("t{$i}", [EnsureMcpContentToken::ABILITY], now()->addDays(30));
        }

        $this->actingAs($editor)->confirmed()
            ->post('/admin/akun/token-ai', ['name' => 'Keenam', 'days' => 30])
            ->assertSessionHasErrors('name');
        $this->assertSame(AiTokenController::MAX_ACTIVE_TOKENS, $editor->tokens()->count());
    }

    public function test_staff_can_only_revoke_own_tokens(): void
    {
        $editor = User::factory()->editor()->create();
        $own = $editor->createToken('milik sendiri', [EnsureMcpContentToken::ABILITY])->accessToken;
        $other = User::factory()->editor()->create()->createToken('milik orang', [EnsureMcpContentToken::ABILITY])->accessToken;

        $this->actingAs($editor)->confirmed()->delete("/admin/akun/token-ai/{$other->id}")->assertNotFound();
        $this->actingAs($editor)->confirmed()->delete("/admin/akun/token-ai/{$own->id}")->assertRedirect();

        $this->assertModelMissing($own);
        $this->assertModelExists($other);
        $this->assertDatabaseHas(AuditLog::class, ['action' => 'user.ai_token_revoked', 'user_id' => $editor->id]);
    }

    public function test_admin_article_list_marks_and_filters_ai_drafts(): void
    {
        $editor = User::factory()->editor()->create();
        Article::factory()->fromMcp($editor, 'Gemini CLI')->create(['title' => 'Draf dari AI']);
        Article::factory()->create(['title' => 'Tulisan manual']);

        $this->actingAs($editor)->get('/admin/articles?source=mcp')
            ->assertInertia(fn (Assert $page) => $page
                ->has('articles.data', 1)
                ->where('articles.data.0.title', 'Draf dari AI')
                ->where('articles.data.0.sourceClient', 'Gemini CLI'));
    }
}
