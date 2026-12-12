<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArticleRequest;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Support\Seo;
use App\Support\UniqueSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Article::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'published', 'scheduled'])],
            'source' => ['nullable', Rule::in([Article::SOURCE_MANUAL, Article::SOURCE_MCP])],
        ]);

        $articles = Article::query()
            ->with('category')
            ->when($filters['q'] ?? null, fn ($query, string $q) => $query->where('title', 'like', '%'.$q.'%'))
            ->when($filters['status'] ?? null, function ($query, string $status) {
                match ($status) {
                    'draft' => $query->where('status', Article::STATUS_DRAFT),
                    'published' => $query->published(),
                    'scheduled' => $query->scheduled(),
                };
            })
            ->when($filters['source'] ?? null, fn ($query, string $source) => $query->where('source', $source))
            ->latest('updated_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Article $article): array => [
                'id' => $article->id,
                'title' => $article->title,
                'category' => $article->category?->name,
                'state' => $article->publicationState(),
                // Asal artikel hanya untuk admin (ADR 0008); tidak pernah dikirim ke halaman publik.
                'sourceClient' => $article->source === Article::SOURCE_MCP ? ($article->source_client ?? 'MCP') : null,
                'publishedAt' => $article->published_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y H:i'),
                'updatedAt' => $article->updated_at->timezone(config('app.display_timezone'))->translatedFormat('d M Y H:i'),
                'editUrl' => route('admin.articles.edit', $article),
                'publicUrl' => $article->publicationState() === 'published' ? route('articles.show', $article->slug) : null,
            ]);

        return Inertia::render('Admin/Articles/Index', [
            'articles' => $articles,
            'filters' => ['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? '', 'source' => $filters['source'] ?? ''],
            'seo' => Seo::make(title: 'Artikel | Admin', noindex: true),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Article::class);

        return $this->form(null);
    }

    public function store(ArticleRequest $request): RedirectResponse
    {
        $article = new Article($request->safe()->except(['slug', 'published_at']));
        $article->slug = $request->validated('slug') ?: UniqueSlug::make(Article::class, $request->validated('title'), maxLength: 200);
        $article->published_at = $request->publishedAt();
        $article->author_id = $request->user()->id;

        DB::transaction(function () use ($article): void {
            $article->save();
            AuditLog::record('article.created', $article);
        });

        return to_route('admin.articles.edit', $article)->with('success', 'Artikel berhasil dibuat.');
    }

    public function edit(Article $article): Response
    {
        Gate::authorize('update', $article);

        return $this->form($article);
    }

    public function update(ArticleRequest $request, Article $article): RedirectResponse
    {
        $article->fill($request->safe()->except(['slug', 'published_at']));
        $article->slug = $request->validated('slug') ?: UniqueSlug::make(Article::class, $request->validated('title'), $article->id, 200);
        $article->published_at = $request->publishedAt($article->published_at);

        DB::transaction(function () use ($article): void {
            $article->save();
            AuditLog::recordChanges('article.updated', $article);
        });

        return to_route('admin.articles.edit', $article)->with('success', 'Perubahan artikel disimpan.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        Gate::authorize('delete', $article);

        DB::transaction(function () use ($article): void {
            AuditLog::record('article.deleted', $article);
            $article->delete();
        });

        return to_route('admin.articles.index')->with('success', 'Artikel dihapus.');
    }

    private function form(?Article $article): Response
    {
        return Inertia::render('Admin/Articles/Form', [
            'article' => $article ? [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'category_id' => $article->category_id,
                'excerpt' => $article->excerpt,
                'cover_image' => $article->cover_image,
                'coverUrl' => $article->coverUrl(),
                'body' => $article->body,
                'meta_title' => $article->meta_title,
                'meta_description' => $article->meta_description,
                'status' => $article->status,
                // Format input datetime-local, dalam zona waktu tampilan.
                'published_at' => $article->published_at?->timezone(config('app.display_timezone'))->format('Y-m-d\TH:i'),
                'state' => $article->publicationState(),
                'sourceClient' => $article->source === Article::SOURCE_MCP ? ($article->source_client ?? 'MCP') : null,
                'publicUrl' => $article->publicationState() === 'published' ? route('articles.show', $article->slug) : null,
                'updateUrl' => route('admin.articles.update', $article),
                'destroyUrl' => route('admin.articles.destroy', $article),
            ] : null,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'storeUrl' => route('admin.articles.store'),
            'displayTimezone' => config('app.display_timezone'),
            'seo' => Seo::make(title: ($article ? 'Ubah artikel' : 'Artikel baru').' | Admin', noindex: true),
        ]);
    }
}
