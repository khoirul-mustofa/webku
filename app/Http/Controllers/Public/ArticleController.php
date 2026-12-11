<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Http\Resources\CategoryResource;
use App\Models\Article;
use App\Models\Category;
use App\Support\Seo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    private const PER_PAGE = 9;

    public function index(): Response
    {
        $articles = Article::published()->with('category')->latest('published_at')->paginate(self::PER_PAGE);

        return $this->renderIndex($articles, null);
    }

    public function category(Category $category): Response
    {
        $articles = $category->articles()->published()->with('category')->latest('published_at')->paginate(self::PER_PAGE);

        return $this->renderIndex($articles, $category);
    }

    public function show(string $slug): Response|RedirectResponse
    {
        $article = Article::published()->with(['category', 'author'])->where('slug', $slug)->first();

        if ($article === null) {
            $moved = Article::findBySlugRedirect(Article::published(), $slug) ?? abort(404);

            return redirect()->route('articles.show', $moved->slug, 301);
        }

        $related = Article::published()
            ->with('category')
            ->whereKeyNot($article->id)
            ->when($article->category_id, fn ($q) => $q->where('category_id', $article->category_id))
            ->latest('published_at')
            ->limit(3)
            ->get();

        $url = route('articles.show', $article->slug);
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $article->title,
            'description' => $article->seoDescription(),
            'datePublished' => $article->published_at->toIso8601String(),
            'dateModified' => $article->updated_at->toIso8601String(),
            'mainEntityOfPage' => $url,
            'publisher' => ['@type' => 'Organization', 'name' => config('app.name')],
        ];
        if ($article->cover_image) {
            $jsonLd['image'] = url($article->coverUrl());
        }
        if ($article->author) {
            $jsonLd['author'] = ['@type' => 'Person', 'name' => $article->author->name];
        }

        return Inertia::render('Articles/Show', [
            'article' => (new ArticleResource($article))->withBody()->resolve(),
            'related' => ArticleResource::collection($related)->resolve(),
            'seo' => Seo::make(
                title: $article->seoTitle(),
                description: $article->seoDescription(),
                canonical: $url,
                type: 'article',
                jsonLd: $jsonLd,
                image: $article->coverUrl(),
            ),
        ]);
    }

    private function renderIndex(LengthAwarePaginator $articles, ?Category $category): Response
    {
        $title = $category ? 'Kategori '.$category->name : 'Artikel & Tutorial';
        $canonical = $category ? route('categories.show', $category) : route('articles.index');
        $page = $articles->currentPage();

        if ($page > 1) {
            $title .= ' (Halaman '.$page.')';
            $canonical .= '?page='.$page;
        }

        return Inertia::render('Articles/Index', [
            'articles' => ArticleResource::collection($articles),
            'categories' => CategoryResource::collection(Category::orderBy('name')->get())->resolve(),
            'currentCategory' => $category ? (new CategoryResource($category))->resolve() : null,
            'allArticlesUrl' => route('articles.index'),
            'seo' => Seo::make(
                title: $title,
                description: $category?->description ?: 'Kumpulan artikel dan tutorial pemrograman berbahasa Indonesia.',
                canonical: $canonical,
            ),
        ]);
    }
}
