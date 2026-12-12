<?php

namespace App\Models;

use App\Support\Markdown;
use Database\Factories\ProductReleaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu versi produk yang bisa diunduh pemegang lisensi (RTD-064, ADR 0006).
 * Dibuat dan dihapus hanya lewat App\Services\Releases\ProductReleaseService.
 */
class ProductRelease extends Model
{
    /** @use HasFactory<ProductReleaseFactory> */
    use HasFactory;

    /** Penanda di file rilis yang diganti sidik jari lisensi saat diunduh. */
    public const WATERMARK_PLACEHOLDER = '__RAKITIDE_LICENSE__';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'released_at' => 'datetime',
            'file_size' => 'integer',
            'watermark_entries' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(LicenseDownload::class);
    }

    public function notesHtml(): ?string
    {
        return filled($this->notes) ? Markdown::toHtml($this->notes) : null;
    }

    /** Rilis ini masuk masa update lisensi (dirilis sebelum `updates_until`). */
    public function isCoveredBy(License $license): bool
    {
        return $license->product_id === $this->product_id
            && $this->released_at->lessThanOrEqualTo($license->updates_until);
    }
}
