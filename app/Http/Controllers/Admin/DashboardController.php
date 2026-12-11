<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ringkasan panel admin: angka utama, artikel terakhir diubah, jadwal terbit,
 * dan kategori terbesar. Setiap daftar dibatasi agar query tetap ringan.
 */
class DashboardController extends Controller
{
    private const LIST_LIMIT = 5;

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $timezone = config('app.display_timezone');
        $now = now();

        return Inertia::render('Admin/Dashboard', [
            'greeting' => $this->greeting($now->copy()->timezone($timezone)),
            'today' => $now->copy()->timezone($timezone)->translatedFormat('l, j F Y'),
            'stats' => [
                'publishedArticles' => Article::published()->count(),
                'publishedLast30Days' => Article::published()->where('published_at', '>=', $now->copy()->subDays(30))->count(),
                'draftArticles' => Article::where('status', Article::STATUS_DRAFT)->count(),
                'scheduledArticles' => Article::scheduled()->count(),
                'categories' => Category::count(),
                'activeProducts' => $user->isAdmin() ? Product::active()->count() : null,
                'draftProducts' => $user->isAdmin() ? Product::where('status', Product::STATUS_DRAFT)->count() : null,
            ],
            'recentArticles' => Article::query()
                ->with(['category:id,name', 'author:id,name'])
                ->latest('updated_at')
                ->limit(self::LIST_LIMIT)
                ->get()
                ->map(fn (Article $article): array => [
                    'id' => $article->id,
                    'title' => $article->title,
                    'category' => $article->category?->name,
                    'author' => $article->author?->name,
                    'state' => $article->publicationState(),
                    'updatedAgo' => $article->updated_at->diffForHumans(),
                    'editUrl' => route('admin.articles.edit', $article),
                ]),
            'upcomingArticles' => Article::query()
                ->scheduled()
                ->oldest('published_at')
                ->limit(self::LIST_LIMIT)
                ->get(['id', 'title', 'published_at'])
                ->map(fn (Article $article): array => [
                    'id' => $article->id,
                    'title' => $article->title,
                    'publishedAt' => $article->published_at->timezone($timezone)->translatedFormat('j M Y, H:i'),
                    'publishesIn' => $article->published_at->diffForHumans(),
                    'editUrl' => route('admin.articles.edit', $article),
                ]),
            'topCategories' => Category::query()
                ->withCount(['articles' => fn ($query) => $query->published()])
                ->orderByDesc('articles_count')
                ->orderBy('name')
                ->limit(self::LIST_LIMIT)
                ->get(['id', 'name'])
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'articles' => $category->articles_count,
                    'editUrl' => route('admin.categories.edit', $category),
                ]),
            'twoFactorEnabled' => $user->hasEnabledTwoFactorAuthentication(),
            'seo' => Seo::make(title: 'Dashboard | Admin', noindex: true),
        ]);
    }

    private function greeting(Carbon $localTime): string
    {
        return match (true) {
            $localTime->hour < 11 => 'Selamat pagi',
            $localTime->hour < 15 => 'Selamat siang',
            $localTime->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
