<?php

namespace App\Models;

use App\Enums\LicenseEdition;
use App\Models\Concerns\HasSlugRedirects;
use App\Support\ImageUploader;
use App\Support\Markdown;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use HasSlugRedirects;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    /** Jumlah maksimal screenshot di galeri produk. */
    public const GALLERY_LIMIT = 8;

    protected $fillable = [
        'name', 'slug', 'tagline', 'icon_image', 'gallery', 'description', 'price', 'sale_price', 'sale_ends_at', 'renewal_price', 'currency',
        'version', 'app_code', 'license_edition', 'activation_limit', 'meta_title', 'meta_description', 'status',
    ];

    protected function casts(): array
    {
        return ['price' => 'integer', 'sale_price' => 'integer', 'sale_ends_at' => 'datetime', 'renewal_price' => 'integer', 'activation_limit' => 'integer', 'gallery' => 'array', 'license_edition' => LicenseEdition::class];
    }

    public function iconUrl(): ?string
    {
        return $this->icon_image ? ImageUploader::url($this->icon_image) : null;
    }

    /** Ikon tampil paling besar 64 px, jadi cukup versi thumbnail. */
    public function iconThumbUrl(): ?string
    {
        return $this->icon_image ? ImageUploader::thumbnailUrl($this->icon_image) : null;
    }

    /**
     * Galeri dengan URL publik; alt kosong diganti nama produk + urutan agar tetap bermakna.
     *
     * @return list<array{path: string, url: string, thumbUrl: string, alt: string}>
     */
    public function galleryImages(): array
    {
        return collect($this->gallery ?? [])
            ->values()
            ->map(fn (array $image, int $index): array => [
                'path' => $image['path'],
                'url' => ImageUploader::url($image['path']),
                'thumbUrl' => ImageUploader::thumbnailUrl($image['path']),
                'alt' => filled($image['alt'] ?? null) ? $image['alt'] : 'Tampilan '.$this->name.' '.($index + 1),
            ])
            ->all();
    }

    /** Gambar sampul untuk kartu dan pratinjau tautan: screenshot pertama. */
    public function coverUrl(): ?string
    {
        $first = $this->gallery[0]['path'] ?? null;

        return $first ? ImageUploader::url($first) : null;
    }

    public function coverThumbUrl(): ?string
    {
        $first = $this->gallery[0]['path'] ?? null;

        return $first ? ImageUploader::thumbnailUrl($first) : null;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', self::STATUS_ACTIVE);
    }

    /** Promo berlaku: harga promo terisi, lebih murah, dan belum lewat batas waktunya (RTD-068). */
    public function isOnSale(): bool
    {
        return $this->sale_price !== null
            && $this->sale_price < $this->price
            && ($this->sale_ends_at === null || $this->sale_ends_at->isFuture());
    }

    /** Harga yang dibayar saat ini; satu-satunya sumber nominal checkout. */
    public function currentPrice(): int
    {
        return $this->isOnSale() ? $this->sale_price : $this->price;
    }

    /** Harga yang sedang berlaku (promo bila ada). */
    public function formattedPrice(): string
    {
        return $this->formatAmount($this->currentPrice());
    }

    /** Harga normal untuk ditampilkan dicoret; null bila tidak sedang promo. */
    public function formattedRegularPrice(): ?string
    {
        return $this->isOnSale() ? $this->formatAmount($this->price) : null;
    }

    private function formatAmount(int $amount): string
    {
        return Number::currency($amount, in: $this->currency, locale: 'id', precision: 0);
    }

    public function descriptionHtml(): string
    {
        return Markdown::toHtml($this->description);
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->name;
    }

    public function seoDescription(): string
    {
        return $this->meta_description ?: Str::limit($this->tagline ?: html_entity_decode(strip_tags($this->descriptionHtml())), 155);
    }

    public function releases(): HasMany
    {
        return $this->hasMany(ProductRelease::class);
    }
}
