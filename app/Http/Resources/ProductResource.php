<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public bool $withDescription = false;

    public function withDescription(): static
    {
        $this->withDescription = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'tagline' => $this->tagline,
            'url' => route('products.show', $this->slug),
            'price' => $this->price,
            'currency' => $this->currency,
            'formattedPrice' => $this->formattedPrice(),
            'version' => $this->version,
            // Tampilan memakai thumbnail; versi penuh hanya untuk galeri dan og:image.
            'iconUrl' => $this->iconThumbUrl(),
            'coverUrl' => $this->coverThumbUrl(),
            'gallery' => $this->when($this->withDescription, fn () => array_map(
                fn (array $image): array => ['url' => $image['url'], 'thumbUrl' => $image['thumbUrl'], 'alt' => $image['alt']],
                $this->galleryImages(),
            )),
            // HTML sudah disanitasi di server (Markdown, html_input=escape).
            'descriptionHtml' => $this->when($this->withDescription, fn () => $this->descriptionHtml()),
        ];
    }
}
