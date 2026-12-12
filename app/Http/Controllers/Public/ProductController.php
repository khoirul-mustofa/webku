<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        $products = Product::active()->latest()->paginate(9);
        $page = $products->currentPage();

        return Inertia::render('Products/Index', [
            'products' => ProductResource::collection($products),
            'seo' => Seo::make(
                title: 'Produk & Aplikasi'.($page > 1 ? ' (Halaman '.$page.')' : ''),
                description: 'Aplikasi digital berlisensi yang siap digunakan untuk bisnis dan pekerjaan Anda.',
                canonical: route('products.index').($page > 1 ? '?page='.$page : ''),
            ),
        ]);
    }

    public function show(string $slug): Response|RedirectResponse
    {
        $product = Product::active()->where('slug', $slug)->first();

        if ($product === null) {
            $moved = Product::findBySlugRedirect(Product::active(), $slug) ?? abort(404);

            return redirect()->route('products.show', $moved->slug, 301);
        }
        $url = route('products.show', $product->slug);
        $images = array_map(fn (array $image): string => url($image['url']), $product->galleryImages());
        $shareImage = $images[0] ?? ($product->iconUrl() ? url($product->iconUrl()) : null);

        return Inertia::render('Products/Show', [
            'product' => (new ProductResource($product))->withDescription()->resolve(),
            'seo' => Seo::make(
                title: $product->seoTitle(),
                description: $product->seoDescription(),
                canonical: $url,
                type: 'product',
                image: $shareImage,
                // Kunci bernilai null (versi, gambar) dibuang agar JSON-LD tetap valid.
                jsonLd: array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'SoftwareApplication',
                    'name' => $product->name,
                    'description' => $product->seoDescription(),
                    'applicationCategory' => 'BusinessApplication',
                    'softwareVersion' => $product->version,
                    'url' => $url,
                    'image' => $shareImage,
                    'screenshot' => $images ?: null,
                    'offers' => array_filter([
                        '@type' => 'Offer',
                        'price' => (string) $product->currentPrice(),
                        'priceCurrency' => $product->currency,
                        'priceValidUntil' => $product->isOnSale() ? $product->sale_ends_at?->toDateString() : null,
                    ], fn (mixed $value): bool => $value !== null),
                ], fn (mixed $value): bool => $value !== null),
            ),
        ]);
    }
}
