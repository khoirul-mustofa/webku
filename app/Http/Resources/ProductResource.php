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
            'price' => $this->currentPrice(),
            'currency' => $this->currency,
            'formattedPrice' => $this->formattedPrice(),
            // Harga normal dicoret selama promo (RTD-068); null bila tidak promo.
            'formattedRegularPrice' => $this->formattedRegularPrice(),
            'saleEndsAt' => $this->isOnSale()
                ? $this->sale_ends_at?->timezone(config('app.display_timezone'))->translatedFormat('j F Y, H:i T')
                : null,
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
