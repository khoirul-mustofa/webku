<?php

namespace App\Mcp\Tools;

use App\Models\Article;
use App\Services\Content\McpArticleDrafts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_article')]
#[Description('Ambil isi lengkap (Markdown) satu artikel yang sudah terbit, atau draf yang kamu buat lewat MCP.')]
#[IsReadOnly]
class GetArticleTool extends ContentTool
{
    public function __construct(private McpArticleDrafts $drafts) {}

    public function handle(Request $request): Response
    {
        $data = $request->validate(['article_id' => ['required', 'integer']]);
        $article = Article::with('category')->find($data['article_id']);
        $state = $article?->publicationState();

        if ($article === null || ($state !== 'published' && ! $this->drafts->canEdit($this->author($request), $article))) {
            return Response::error('Artikel tidak ditemukan, atau draf ini bukan buatanmu.');
        }

        return Response::json([
            'id' => $article->id,
            'title' => $article->title,
            'slug' => $article->slug,
            'state' => $state,
            'editable' => $this->drafts->canEdit($this->author($request), $article),
            'category_id' => $article->category_id,
            'category' => $article->category?->name,
            'excerpt' => $article->excerpt,
            'cover_image' => $article->cover_image,
            'meta_title' => $article->meta_title,
            'meta_description' => $article->meta_description,
            'body' => $article->body,
            'path' => $state === 'published' ? '/artikel/'.$article->slug : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'article_id' => $schema->integer()->description('id dari search_articles.')->required(),
        ];
    }
}
