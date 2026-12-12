<?php

namespace App\Mcp\Tools;

use App\Models\Article;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('search_articles')]
#[Description('Cari artikel yang sudah ada (terbit maupun draf) berdasarkan judul atau ringkasan, untuk menghindari topik ganda dan mencari tautan internal.')]
#[IsReadOnly]
class SearchArticlesTool extends ContentTool
{
    private const MAX_RESULTS = 20;

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'query' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_RESULTS],
        ]);

        $articles = Article::query()
            ->with('category')
            ->when($data['query'] ?? null, fn ($query, string $q) => $query->where(
                fn ($where) => $where->where('title', 'like', '%'.$q.'%')->orWhere('excerpt', 'like', '%'.$q.'%')
            ))
            ->latest('updated_at')
            ->limit($data['limit'] ?? 10)
            ->get()
            ->map(fn (Article $article): array => [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'state' => $article->publicationState(),
                'category' => $article->category?->name,
                'excerpt' => $article->excerpt,
                'path' => $article->publicationState() === 'published' ? '/artikel/'.$article->slug : null,
            ]);

        return Response::json($articles->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Kata kunci judul atau ringkasan. Kosongkan untuk artikel terbaru.'),
            'limit' => $schema->integer()->min(1)->max(self::MAX_RESULTS)->description('Jumlah hasil, default 10.'),
        ];
    }
}
