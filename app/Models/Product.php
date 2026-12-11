<?php

namespace App\Models;

use App\Models\Concerns\HasSlugRedirects;
use App\Support\Markdown;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use HasSlugRedirects;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    protected $fillable = [
        'name', 'slug', 'tagline', 'description', 'price', 'currency',
        'version', 'activation_limit', 'meta_title', 'meta_description', 'status',
    ];

    protected function casts(): array
    {
        return ['price' => 'integer', 'activation_limit' => 'integer'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', self::STATUS_ACTIVE);
    }

    public function formattedPrice(): string
    {
        return Number::currency($this->price, in: $this->currency, locale: 'id', precision: 0);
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
}
