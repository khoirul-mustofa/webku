<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = view('public.sitemap', [
            'articles' => Article::published()->latest('published_at')->get(['slug', 'updated_at']),
            'categories' => Category::get(['slug', 'updated_at']),
            'products' => Product::active()->latest()->get(['slug', 'updated_at']),
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (app()->environment('production')) {
            $lines[] = 'Disallow:';
        } else {
            // Jangan biarkan staging/local terindeks.
            $lines[] = 'Disallow: /';
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
