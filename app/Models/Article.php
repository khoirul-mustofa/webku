<?php

namespace App\Models;

use App\Models\Concerns\HasSlugRedirects;
use App\Support\ImageUploader;
use App\Support\Markdown;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    use HasSlugRedirects;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /** Asal artikel (ADR 0008). Hanya untuk admin; jangan dikirim ke halaman publik. */
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_MCP = 'mcp';

    protected $fillable = [
        'category_id', 'author_id', 'title', 'slug', 'excerpt', 'cover_image', 'body',
        'meta_title', 'meta_description', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** Status tampilan: `draft`, `scheduled` (terbit di masa depan), atau `published`. */
    public function publicationState(): string
    {
        if ($this->status !== self::STATUS_PUBLISHED || $this->published_at === null) {
            return 'draft';
        }

        return $this->published_at->isFuture() ? 'scheduled' : 'published';
    }

    /** Artikel berstatus terbit dengan tanggal terbit di masa depan. */
    public function scopeScheduled(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED)->where('published_at', '>', now());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Hanya artikel berstatus published yang waktu terbitnya sudah lewat. */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** Body disimpan sebagai Markdown; HTML mentah di-escape untuk mencegah XSS. */
    public function bodyHtml(): string
    {
        return Markdown::toHtml($this->body);
    }

    /** URL relatif gambar sampul, atau null. */
    public function coverUrl(): ?string
    {
        return $this->cover_image ? ImageUploader::url($this->cover_image) : null;
    }

    /** Versi kecil sampul untuk kartu daftar artikel. */
    public function coverThumbUrl(): ?string
    {
        return $this->cover_image ? ImageUploader::thumbnailUrl($this->cover_image) : null;
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->title;
    }

    public function seoDescription(): string
    {
        return $this->meta_description ?: Str::limit($this->excerpt ?: html_entity_decode(strip_tags($this->bodyHtml())), 155);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->body)) / 200));
    }
}
