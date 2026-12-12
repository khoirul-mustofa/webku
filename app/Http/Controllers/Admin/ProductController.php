<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LicenseEdition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\AuditLog;
use App\Models\Product;
use App\Support\ImageUploader;
use App\Support\Seo;
use App\Support\UniqueSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([Product::STATUS_DRAFT, Product::STATUS_ACTIVE])],
        ]);

        $products = Product::query()
            ->when($filters['q'] ?? null, fn ($query, string $q) => $query->where('name', 'like', '%'.$q.'%'))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->formattedPrice(),
                'onSale' => $product->isOnSale(),
                'version' => $product->version,
                'status' => $product->status,
                'editUrl' => route('admin.products.edit', $product),
                'releasesUrl' => route('admin.products.releases.index', $product),
                'publicUrl' => $product->status === Product::STATUS_ACTIVE ? route('products.show', $product->slug) : null,
            ]);

        return Inertia::render('Admin/Products/Index', [
            'products' => $products,
            'filters' => ['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? ''],
            'seo' => Seo::make(title: 'Produk | Admin', noindex: true),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Product::class);

        return $this->form(null);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = new Product($request->productAttributes());
        $product->slug = $request->validated('slug') ?: UniqueSlug::make(Product::class, $request->validated('name'), maxLength: 170);
        $product->currency = 'IDR';

        DB::transaction(function () use ($product): void {
            $product->save();
            AuditLog::record('product.created', $product);
        });

        return to_route('admin.products.edit', $product)->with('success', 'Produk berhasil dibuat.');
    }

    public function edit(Product $product): Response
    {
        Gate::authorize('update', $product);

        return $this->form($product);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->fill($request->productAttributes());
        $product->slug = $request->validated('slug') ?: UniqueSlug::make(Product::class, $request->validated('name'), $product->id, 170);

        DB::transaction(function () use ($product): void {
            $product->save();
            AuditLog::recordChanges('product.updated', $product);
        });

        return to_route('admin.products.edit', $product)->with('success', 'Perubahan produk disimpan.');
    }

    /**
     * Hapus permanen. Order dan lisensi yang sudah ada tetap tersimpan karena menyalin data produk
     * (product_id menjadi null). Untuk produk yang pernah dibeli, lebih baik ubah status ke draft.
     */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        DB::transaction(function () use ($product): void {
            AuditLog::record('product.deleted', $product);
            $product->delete();
        });

        return to_route('admin.products.index')->with('success', 'Produk dihapus.');
    }

    private function form(?Product $product): Response
    {
        return Inertia::render('Admin/Products/Form', [
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'tagline' => $product->tagline,
                'icon_image' => $product->icon_image,
                'iconUrl' => $product->iconUrl(),
                // Alt mentah (boleh kosong) agar form tidak menyimpan alt bawaan sebagai isian.
                'gallery' => array_map(fn (array $image): array => [
                    'path' => $image['path'],
                    'url' => ImageUploader::thumbnailUrl($image['path']),
                    'alt' => $image['alt'] ?? '',
                ], $product->gallery ?? []),
                'description' => $product->description,
                'price' => $product->price,
                'sale_price' => $product->sale_price,
                'renewal_price' => $product->renewal_price,
                'sale_ends_at' => $product->sale_ends_at?->timezone(config('app.display_timezone'))->format('Y-m-d\\TH:i'),
                'version' => $product->version,
                'activation_limit' => $product->activation_limit,
                'app_code' => $product->app_code,
                'license_edition' => $product->license_edition?->value,
                'meta_title' => $product->meta_title,
                'meta_description' => $product->meta_description,
                'status' => $product->status,
                'publicUrl' => $product->status === Product::STATUS_ACTIVE ? route('products.show', $product->slug) : null,
                'updateUrl' => route('admin.products.update', $product),
                'releasesUrl' => route('admin.products.releases.index', $product),
                'destroyUrl' => route('admin.products.destroy', $product),
            ] : null,
            'storeUrl' => route('admin.products.store'),
            'galleryLimit' => Product::GALLERY_LIMIT,
            'displayTimezone' => config('app.display_timezone'),
            'editions' => collect(LicenseEdition::cases())->map(fn (LicenseEdition $edition): array => ['value' => $edition->value, 'label' => $edition->label()]),
            'seo' => Seo::make(title: ($product ? 'Ubah produk' : 'Produk baru').' | Admin', noindex: true),
        ]);
    }
}
