<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Http\Resources\ProductResource;
use App\Models\Article;
use App\Models\Product;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $articles = Article::published()->with('category')->latest('published_at')->limit(3)->get();
        $products = Product::active()->latest()->limit(3)->get();

        return Inertia::render('Home', [
            'articles' => ArticleResource::collection($articles)->resolve(),
            'products' => ProductResource::collection($products)->resolve(),
            'seo' => Seo::make(canonical: route('home'), jsonLd: [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => config('app.name'),
                'url' => route('home'),
            ]),
        ]);
    }
}
