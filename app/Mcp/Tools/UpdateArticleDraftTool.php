<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\ArticleFieldsSchema;
use App\Models\Article;
use App\Services\Content\McpArticleDrafts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update_article_draft')]
#[Description('Ubah draf yang kamu buat lewat MCP. Kirim hanya kolom yang berubah; hasilnya divalidasi ulang terhadap standar konten. Artikel terbit tidak bisa diubah lewat sini.')]
#[IsIdempotent]
class UpdateArticleDraftTool extends ContentTool
{
    use ArticleFieldsSchema;

    public function __construct(private McpArticleDrafts $drafts) {}

    public function handle(Request $request): Response
    {
        $data = $request->validate(['article_id' => ['required', 'integer']]);
        $article = Article::find($data['article_id']);

        if ($article === null) {
            return Response::error('Artikel tidak ditemukan.');
        }

        $article = $this->drafts->update($this->author($request), $this->clientName($request), $article, $request->all());

        return Response::json([
            'id' => $article->id,
            'slug' => $article->slug,
            'state' => 'draft',
            'admin_url' => route('admin.articles.edit', $article),
            'message' => 'Draf diperbarui.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'article_id' => $schema->integer()->description('id draf dari create_article_draft atau search_articles.')->required(),
            ...$this->articleFields($schema, required: false),
        ];
    }
}
