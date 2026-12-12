<?php

namespace App\Mcp\Tools;

use App\Models\Category;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_categories')]
#[Description('Daftar kategori artikel RakitIde. Pakai id-nya sebagai category_id saat membuat draf.')]
#[IsReadOnly]
class ListCategoriesTool extends ContentTool
{
    public function handle(Request $request): Response
    {
        $categories = Category::query()->orderBy('name')->get()->map(fn (Category $category): array => [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'path' => '/kategori/'.$category->slug,
        ]);

        return Response::json($categories->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
