<?php

namespace Tests\Feature\Mcp;

use App\Http\Middleware\EnsureMcpContentToken;
use App\Mcp\Servers\ContentServer;
use App\Mcp\Tools\CreateArticleDraftTool;
use App\Mcp\Tools\GetArticleTool;
use App\Mcp\Tools\UpdateArticleDraftTool;
use App\Mcp\Tools\UploadImageTool;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContentServerTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return ContentStandardTest::validArticle([
            'category_id' => Category::factory()->create()->id,
            ...$overrides,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function initialize(): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => (object) [],
                'clientInfo' => ['name' => 'test', 'version' => '1.0'],
            ],
        ];
    }

    /** Kirim request MCP dengan token; guard di-reset agar user request sebelumnya tidak terbawa. */
    private function mcp(?string $token): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return ($token === null ? $this : $this->withToken($token))->postJson('/mcp/konten', $this->initialize());
    }

    public function test_endpoint_requires_a_staff_token_with_the_draft_ability(): void
    {
        $this->mcp(null)->assertUnauthorized();

        $customer = User::factory()->create()->createToken('x', [EnsureMcpContentToken::ABILITY])->plainTextToken;
        $this->mcp($customer)->assertForbidden();

        $wrongAbility = User::factory()->editor()->create()->createToken('x', ['other'])->plainTextToken;
        $this->mcp($wrongAbility)->assertForbidden();

        $expired = User::factory()->editor()->create()->createToken('x', [EnsureMcpContentToken::ABILITY], now()->subMinute())->plainTextToken;
        $this->mcp($expired)->assertUnauthorized();

        $adminWithout2fa = User::factory()->admin()->withoutTwoFactor()->create()->createToken('x', [EnsureMcpContentToken::ABILITY])->plainTextToken;
        $this->mcp($adminWithout2fa)->assertForbidden();
    }

    public function test_staff_token_receives_content_standard_as_server_instructions(): void
    {
        $token = User::factory()->editor()->create()->createToken('Claude Code', [EnsureMcpContentToken::ABILITY])->plainTextToken;

        $this->mcp($token)
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'RakitIde Konten')
            ->assertJsonPath('result.instructions', fn (string $instructions): bool => str_contains($instructions, 'Standar Konten Artikel')
                && str_contains($instructions, 'search_articles'));
    }

    public function test_create_always_saves_a_draft_for_the_token_owner(): void
    {
        $editor = User::factory()->editor()->create();

        ContentServer::actingAs($editor)
            ->tool(CreateArticleDraftTool::class, [...$this->payload(), 'status' => 'published', 'published_at' => now()->toDateTimeString()])
            ->assertOk()
            ->assertSee('menunggu review editor');

        $article = Article::sole();
        $this->assertSame(Article::STATUS_DRAFT, $article->status);
        $this->assertNull($article->published_at);
        $this->assertSame(Article::SOURCE_MCP, $article->source);
        $this->assertSame($editor->id, $article->author_id);
        $this->assertSame('cara-backup-database-web-school-secara-otomatis', $article->slug);
        $this->assertDatabaseHas(AuditLog::class, ['action' => 'article.mcp_created', 'user_id' => $editor->id, 'subject_id' => $article->id]);
    }

    public function test_create_rejects_articles_that_break_the_standard(): void
    {
        ContentServer::actingAs(User::factory()->editor()->create())
            ->tool(CreateArticleDraftTool::class, $this->payload(['body' => '# Judul ganda', 'excerpt' => 'Pendek.']))
            ->assertHasErrors(['minimal 300 kata', 'H1', 'Ringkasan harus']);

        $this->assertDatabaseCount(Article::class, 0);
    }

    public function test_update_is_limited_to_own_unpublished_mcp_drafts(): void
    {
        $editor = User::factory()->editor()->create();
        $own = Article::factory()->fromMcp($editor)->create($this->payload());
        $others = Article::factory()->fromMcp(User::factory()->editor()->create())->create($this->payload(['title' => 'Draf milik editor lain yang cukup panjang']));
        $manual = Article::factory()->draft()->create(['author_id' => $editor->id]);
        $published = Article::factory()->create(['author_id' => $editor->id, 'source' => Article::SOURCE_MCP]);

        foreach ([$others, $manual, $published] as $article) {
            ContentServer::actingAs($editor)
                ->tool(UpdateArticleDraftTool::class, ['article_id' => $article->id, 'title' => 'Judul baru yang cukup panjang untuk lolos'])
                ->assertHasErrors(['Hanya draf yang dibuat lewat MCP']);
        }

        ContentServer::actingAs($editor)
            ->tool(UpdateArticleDraftTool::class, ['article_id' => $own->id, 'title' => 'Cara Memulihkan Backup Database Web School'])
            ->assertOk();

        $this->assertSame('Cara Memulihkan Backup Database Web School', $own->fresh()->title);
        $this->assertSame(Article::STATUS_DRAFT, $own->fresh()->status);
        $this->assertDatabaseHas(AuditLog::class, ['action' => 'article.mcp_updated', 'subject_id' => $own->id]);
    }

    public function test_get_article_hides_drafts_of_other_staff(): void
    {
        $editor = User::factory()->editor()->create();
        $othersDraft = Article::factory()->fromMcp(User::factory()->editor()->create())->create(['body' => 'rahasia draf']);
        $published = Article::factory()->create(['body' => 'isi terbit']);

        ContentServer::actingAs($editor)->tool(GetArticleTool::class, ['article_id' => $othersDraft->id])
            ->assertHasErrors()
            ->assertDontSee('rahasia draf');
        ContentServer::actingAs($editor)->tool(GetArticleTool::class, ['article_id' => $published->id])
            ->assertOk()
            ->assertSee('isi terbit');
    }

    public function test_upload_image_stores_a_reprocessed_image(): void
    {
        Storage::fake('public');
        $png = base64_encode(UploadedFile::fake()->image('a.png', 60, 40)->getContent());

        $response = ContentServer::actingAs(User::factory()->editor()->create())
            ->tool(UploadImageTool::class, ['image_base64' => 'data:image/png;base64,'.$png])
            ->assertOk()
            ->assertSee('/storage/uploads/');

        $this->assertCount(2, Storage::disk('public')->allFiles('uploads'));

        ContentServer::actingAs(User::factory()->editor()->create())
            ->tool(UploadImageTool::class, ['image_base64' => base64_encode('bukan gambar')])
            ->assertHasErrors();
    }

    public function test_public_article_page_never_reveals_ai_origin(): void
    {
        $this->withoutVite();
        $article = Article::factory()->create(['source' => Article::SOURCE_MCP, 'source_client' => 'Claude Desktop']);

        $this->get('/artikel/'.$article->slug)
            ->assertOk()
            ->assertDontSee('Claude Desktop')
            ->assertInertia(fn (Assert $page) => $page
                ->missing('article.source')
                ->missing('article.sourceClient')
                ->missing('article.source_client'));
    }
}
