<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $isAdmin = $request->user()->isAdmin();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'publishedArticles' => Article::published()->count(),
                'draftArticles' => Article::where('status', Article::STATUS_DRAFT)->count(),
                'categories' => Category::count(),
                'activeProducts' => $isAdmin ? Product::active()->count() : null,
            ],
            'seo' => Seo::make(title: 'Dashboard Admin', noindex: true),
        ]);
    }
}
