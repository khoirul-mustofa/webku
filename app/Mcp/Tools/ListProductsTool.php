<?php

namespace App\Mcp\Tools;

use App\Models\Product;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_products')]
#[Description('Produk aktif RakitIde beserta deskripsinya. Klaim tentang produk di artikel wajib sesuai data ini; tautkan dengan path-nya.')]
#[IsReadOnly]
class ListProductsTool extends ContentTool
{
    public function handle(Request $request): Response
    {
        $products = Product::query()->active()->orderBy('name')->get()->map(fn (Product $product): array => [
            'name' => $product->name,
            'slug' => $product->slug,
            'path' => '/produk/'.$product->slug,
            'tagline' => $product->tagline,
            'version' => $product->version,
            'edition' => $product->license_edition?->value,
            'price_idr' => $product->currentPrice(),
            'description' => $product->description,
        ]);

        return Response::json($products->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
