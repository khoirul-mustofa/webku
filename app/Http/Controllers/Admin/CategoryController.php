<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Support\Seo;
use App\Support\UniqueSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Category::class);

        $categories = Category::query()
            ->withCount('articles')
            ->orderBy('name')
            ->paginate(30)
            ->through(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'articlesCount' => $category->articles_count,
                'editUrl' => route('admin.categories.edit', $category),
            ]);

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $categories,
            'seo' => Seo::make(title: 'Kategori | Admin', noindex: true),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Category::class);

        return $this->form(null);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = new Category($request->safe()->except('slug'));
        $category->slug = $request->validated('slug') ?: UniqueSlug::make(Category::class, $request->validated('name'), maxLength: 120);

        DB::transaction(function () use ($category): void {
            $category->save();
            AuditLog::record('category.created', $category);
        });

        return to_route('admin.categories.index')->with('success', 'Kategori berhasil dibuat.');
    }

    public function edit(Category $category): Response
    {
        Gate::authorize('update', $category);

        return $this->form($category);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->fill($request->safe()->except('slug'));
        $category->slug = $request->validated('slug') ?: UniqueSlug::make(Category::class, $request->validated('name'), $category->id, 120);

        DB::transaction(function () use ($category): void {
            $category->save();
            AuditLog::recordChanges('category.updated', $category);
        });

        return to_route('admin.categories.index')->with('success', 'Perubahan kategori disimpan.');
    }

    /** Artikel di kategori ini tetap ada, kategorinya menjadi kosong (FK null on delete). */
    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        DB::transaction(function () use ($category): void {
            AuditLog::record('category.deleted', $category);
            $category->delete();
        });

        return to_route('admin.categories.index')->with('success', 'Kategori dihapus.');
    }

    private function form(?Category $category): Response
    {
        return Inertia::render('Admin/Categories/Form', [
            'category' => $category ? [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'articlesCount' => $category->articles()->count(),
                'updateUrl' => route('admin.categories.update', $category),
                'destroyUrl' => route('admin.categories.destroy', $category),
            ] : null,
            'storeUrl' => route('admin.categories.store'),
            'seo' => Seo::make(title: ($category ? 'Ubah kategori' : 'Kategori baru').' | Admin', noindex: true),
        ]);
    }
}
