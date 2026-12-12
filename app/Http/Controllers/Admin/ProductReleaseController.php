<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductReleaseRequest;
use App\Models\Product;
use App\Models\ProductRelease;
use App\Services\Releases\ProductReleaseService;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

/** Rilis (file ZIP) per produk untuk diunduh pemegang lisensi (RTD-064). */
class ProductReleaseController extends Controller
{
    public function index(Product $product): Response
    {
        Gate::authorize('update', $product);
        $timezone = config('app.display_timezone');

        $releases = $product->releases()->withCount('downloads')->latest('released_at')->latest('id')->get()
            ->map(fn (ProductRelease $release): array => [
                'id' => $release->id,
                'version' => $release->version,
                'releasedAt' => $release->released_at->timezone($timezone)->translatedFormat('d M Y'),
                'fileName' => $release->file_name,
                'fileSize' => Number::fileSize($release->file_size, precision: 1),
                'checksum' => $release->checksum,
                'watermarkCount' => count($release->watermark_entries ?? []),
                'downloadsCount' => $release->downloads_count,
                'notes' => $release->notes,
                'destroyUrl' => route('admin.products.releases.destroy', [$product, $release]),
            ]);

        return Inertia::render('Admin/Products/Releases', [
            'product' => [
                'name' => $product->name,
                'appCode' => $product->app_code,
                'editUrl' => route('admin.products.edit', $product),
                'storeUrl' => route('admin.products.releases.store', $product),
            ],
            'releases' => $releases,
            'today' => now($timezone)->toDateString(),
            'maxUploadMb' => intdiv(ProductReleaseRequest::MAX_KILOBYTES, 1024),
            'placeholder' => ProductRelease::WATERMARK_PLACEHOLDER,
            'seo' => Seo::make(title: 'Rilis '.$product->name.' | Admin', noindex: true),
        ]);
    }

    public function store(ProductReleaseRequest $request, Product $product, ProductReleaseService $releases): RedirectResponse
    {
        $file = $request->file('file');

        $release = $releases->store(
            product: $product,
            sourcePath: $file->getRealPath(),
            originalName: $file->getClientOriginalName(),
            version: $request->validated('version'),
            notes: $request->validated('notes'),
            releasedAt: Carbon::parse($request->validated('released_at'), config('app.display_timezone'))->startOfDay()->utc(),
            actor: $request->user(),
        );

        $watermarks = count($release->watermark_entries ?? []);

        return back()->with('success', $watermarks > 0
            ? "Rilis {$release->version} diunggah. Watermark ditemukan di {$watermarks} file."
            : "Rilis {$release->version} diunggah. Penanda watermark tidak ditemukan, jadi file diunduh tanpa watermark.");
    }

    public function destroy(Product $product, ProductRelease $release, ProductReleaseService $releases): RedirectResponse
    {
        Gate::authorize('update', $product);
        abort_unless($release->product_id === $product->id, 404);

        $releases->delete($release, request()->user());

        return back()->with('success', "Rilis {$release->version} dihapus.");
    }
}
