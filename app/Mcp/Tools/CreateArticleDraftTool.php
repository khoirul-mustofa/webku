<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\ArticleFieldsSchema;
use App\Services\Content\McpArticleDrafts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_article_draft')]
#[Description('Buat draf artikel baru. Selalu tersimpan sebagai draf dan diterbitkan editor setelah review. Ditolak bila melanggar standar konten; perbaiki sesuai pesan error.')]
class CreateArticleDraftTool extends ContentTool
{
    use ArticleFieldsSchema;

    public function __construct(private McpArticleDrafts $drafts) {}

    public function handle(Request $request): Response
    {
        $article = $this->drafts->create($this->author($request), $this->clientName($request), $request->all());

        return Response::json([
            'id' => $article->id,
            'slug' => $article->slug,
            'state' => 'draft',
            'admin_url' => route('admin.articles.edit', $article),
            'message' => 'Draf tersimpan dan menunggu review editor.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->articleFields($schema, required: true);
    }
}
